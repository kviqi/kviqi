<?php

namespace App\Jobs;

use App\Actions\AiSettings\Helpers\PromptWithStackAi;
use App\Actions\ContainerBrief\Data\ContainerBriefData;
use App\Actions\ContainerBrief\Helpers\CollectContainerBriefSnapshot;
use App\Actions\Realtime\BroadcastStackChange;
use App\Ai\Agents\ContainerBriefAgent;
use App\Enums\ContainerBriefStatus;
use App\Models\Container;
use App\Models\ContainerBrief;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Attributes\UniqueFor;
use Laravel\Ai\Responses\StructuredAgentResponse;
use Throwable;

#[Tries(1)]
#[Timeout(80)]
#[UniqueFor(300)]
class GenerateContainerBriefJob implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $containerBriefId,
        public readonly int $containerId,
    ) {
        $this->onQueue('ai');
    }

    public function uniqueId(): string
    {
        return 'container-brief-'.$this->containerId;
    }

    /**
     * Generate the status brief for a queued container.
     */
    public function handle(
        CollectContainerBriefSnapshot $collectContainerBriefSnapshot,
        PromptWithStackAi $promptWithStackAi,
        BroadcastStackChange $broadcastStackChange,
    ): void {
        $brief = ContainerBrief::query()->find($this->containerBriefId);

        if ($brief === null || $brief->status === ContainerBriefStatus::Completed) {
            return;
        }

        $container = Container::query()->find($brief->container_id);
        $settings = $promptWithStackAi->settings((int) $brief->stack_id);

        if ($container === null || $settings === null) {
            $this->markFailed($brief, 'Standup AI is not configured for this workspace.', $broadcastStackChange);

            return;
        }

        $brief->update(['status' => ContainerBriefStatus::Processing]);

        $snapshot = $collectContainerBriefSnapshot->handle($container);

        if ($collectContainerBriefSnapshot->isEmpty($snapshot)) {
            $brief->update([
                'status' => ContainerBriefStatus::Completed,
                'ran_at' => now(),
                'summary' => ContainerBriefData::emptySummary(),
                'error_message' => null,
            ]);
            $broadcastStackChange->forStackId((int) $brief->stack_id, 'container_brief', $brief->public_id);

            return;
        }

        $response = $promptWithStackAi->handle($settings, new ContainerBriefAgent, $this->buildPrompt($container, $snapshot), timeout: 60);

        if ($response === null) {
            $this->markFailed($brief, 'The status brief could not be written. Try again in a moment.', $broadcastStackChange);

            return;
        }

        $summary = $response instanceof StructuredAgentResponse ? $response->structured : [];
        $focus = trim((string) ($summary['focus'] ?? ''));

        if ($focus === '') {
            $this->markFailed($brief, 'The status brief came back empty.', $broadcastStackChange);

            return;
        }

        $brief->update([
            'status' => ContainerBriefStatus::Completed,
            'ran_at' => now(),
            'summary' => [
                'focus' => $focus,
                'finished' => $this->items($summary['finished'] ?? []),
                'unfinished' => $this->items($summary['unfinished'] ?? []),
                'in_progress' => $this->items($summary['in_progress'] ?? []),
                'needs_action' => $this->items($summary['needs_action'] ?? []),
            ],
            'error_message' => null,
        ]);

        $broadcastStackChange->forStackId((int) $brief->stack_id, 'container_brief', $brief->public_id);
    }

    /**
     * Mark the brief failed when the job exhausts its attempt.
     */
    public function failed(?Throwable $exception): void
    {
        $brief = ContainerBrief::query()->find($this->containerBriefId);

        if ($brief === null || $brief->status === ContainerBriefStatus::Completed) {
            return;
        }

        $this->markFailed($brief, $exception?->getMessage() ?? 'Status brief failed.');
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function buildPrompt(Container $container, array $snapshot): string
    {
        $payload = json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        return <<<PROMPT
Container: {$container->name}
Write the status brief from this task snapshot.

{$payload}
PROMPT;
    }

    /**
     * @return list<array{title: string, detail: string}>
     */
    private function items(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $normalized = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $title = trim((string) ($item['title'] ?? ''));
            $detail = trim((string) ($item['detail'] ?? ''));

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

    private function markFailed(ContainerBrief $brief, string $message, ?BroadcastStackChange $broadcastStackChange = null): void
    {
        $brief->update([
            'status' => ContainerBriefStatus::Failed,
            'error_message' => mb_substr(trim($message), 0, 500),
        ]);

        ($broadcastStackChange ?? app(BroadcastStackChange::class))->forStackId(
            (int) $brief->stack_id,
            'container_brief',
            $brief->public_id,
        );
    }
}
