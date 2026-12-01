<?php

namespace App\Jobs;

use App\Actions\AiSettings\Helpers\ApplyStackAiCredentials;
use App\Actions\Realtime\BroadcastUserChange;
use App\Actions\Standup\Helpers\CollectStandupActivity;
use App\Ai\Agents\StandupDigestAgent;
use App\Enums\StandupNoteStatus;
use App\Models\StackAiSetting;
use App\Models\StandupNote;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Attributes\UniqueFor;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Responses\StructuredAgentResponse;
use Throwable;

#[Tries(1)]
#[Timeout(80)]
#[UniqueFor(300)]
class GenerateStandupNoteJob implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $standupNoteId,
        public readonly int $userId,
    ) {
        $this->onQueue('ai');
    }

    public function uniqueId(): string
    {
        return 'standup-'.$this->userId;
    }

    /**
     * Generate the standup digest for a queued note.
     */
    public function handle(
        CollectStandupActivity $collectStandupActivity,
        ApplyStackAiCredentials $applyStackAiCredentials,
        BroadcastUserChange $broadcastUserChange,
    ): void {
        $note = StandupNote::query()->find($this->standupNoteId);

        if ($note === null || $note->status === StandupNoteStatus::Completed) {
            return;
        }

        $user = User::query()->find($this->userId);
        $settings = StackAiSetting::query()
            ->where('stack_id', $note->stack_id)
            ->first();

        if ($user === null || $settings === null || ! $settings->isReady()) {
            $this->markFailed($note, 'Standup AI is not configured for this workspace.', $broadcastUserChange);

            return;
        }

        $note->update(['status' => StandupNoteStatus::Processing]);

        $activity = $collectStandupActivity->handle($user, $note->period_start);

        if ($collectStandupActivity->isEmpty($activity)) {
            $note->update([
                'status' => StandupNoteStatus::Completed,
                'ran_at' => now(),
                'pointers' => [[
                    'title' => 'No recent activity',
                    'detail' => 'Nothing changed on your assigned tasks since the last standup window.',
                ]],
                'error_message' => null,
            ]);

            $broadcastUserChange->handle($this->userId, 'standup', $note->public_id);

            return;
        }

        $applyStackAiCredentials->handle($settings);

        $response = (new StandupDigestAgent)->prompt(
            $this->buildPrompt($user, $activity),
            provider: Lab::from($settings->provider->value),
            model: $settings->model,
            timeout: 60,
        );

        $pointers = $this->normalizePointers(
            $response instanceof StructuredAgentResponse
                ? ($response->structured['pointers'] ?? [])
                : [],
        );

        if ($pointers === []) {
            $this->markFailed($note, 'The standup agent returned no pointers.', $broadcastUserChange);

            return;
        }

        $note->update([
            'status' => StandupNoteStatus::Completed,
            'ran_at' => now(),
            'pointers' => $pointers,
            'error_message' => null,
        ]);

        $broadcastUserChange->handle($this->userId, 'standup', $note->public_id);
    }

    /**
     * Mark the note failed when the job exhausts retries.
     */
    public function failed(?Throwable $exception): void
    {
        $note = StandupNote::query()->find($this->standupNoteId);

        if ($note === null || $note->status === StandupNoteStatus::Completed) {
            return;
        }

        $this->markFailed($note, $exception?->getMessage() ?? 'Standup generation failed.');
    }

    /**
     * @param  array<string, mixed>  $activity
     */
    private function buildPrompt(User $user, array $activity): string
    {
        $payload = json_encode($activity, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        return <<<PROMPT
User: {$user->name}
Summarize the following task activity into standup pointers.

{$payload}
PROMPT;
    }

    /**
     * @return list<array{title: string, detail: string}>
     */
    private function normalizePointers(mixed $pointers): array
    {
        if (! is_array($pointers)) {
            return [];
        }

        $normalized = [];

        foreach ($pointers as $pointer) {
            if (! is_array($pointer)) {
                continue;
            }

            $title = trim((string) ($pointer['title'] ?? ''));
            $detail = trim((string) ($pointer['detail'] ?? ''));

            if ($title === '' && $detail === '') {
                continue;
            }

            $normalized[] = [
                'title' => $title !== '' ? $title : 'Update',
                'detail' => $detail,
            ];
        }

        return $normalized;
    }

    private function markFailed(StandupNote $note, string $message, ?BroadcastUserChange $broadcastUserChange = null): void
    {
        $note->update([
            'status' => StandupNoteStatus::Failed,
            'error_message' => $message,
        ]);

        ($broadcastUserChange ?? app(BroadcastUserChange::class))->handle(
            $this->userId,
            'standup',
            $note->public_id,
        );
    }
}
