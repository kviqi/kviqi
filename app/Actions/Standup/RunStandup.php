<?php

namespace App\Actions\Standup;

use App\Actions\Realtime\BroadcastUserChange;
use App\Actions\Standup\Data\StandupNoteData;
use App\Actions\Standup\Helpers\CollectStandupActivity;
use App\Actions\Standup\Helpers\GenerateStandupNotePublicId;
use App\Enums\StandupNoteStatus;
use App\Jobs\GenerateStandupNoteJob;
use App\Models\StackAiSetting;
use App\Models\StandupNote;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RunStandup
{
    public function __construct(
        private readonly GenerateStandupNotePublicId $generateStandupNotePublicId,
        private readonly CollectStandupActivity $collectStandupActivity,
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * Queue (or immediately complete) a standup digest for the user.
     *
     * @throws ValidationException
     */
    public function handle(User $user): StandupNoteData
    {
        if (! $user->hasStack()) {
            throw ValidationException::withMessages([
                'stack' => ['Complete workspace onboarding first.'],
            ]);
        }

        $settings = StackAiSetting::query()
            ->where('stack_id', $user->stack_id)
            ->first();

        if ($settings === null || ! $settings->isReady()) {
            throw ValidationException::withMessages([
                'standup' => ['Standup AI is not enabled for this workspace.'],
            ]);
        }

        $pending = StandupNote::query()
            ->where('user_id', $user->id)
            ->where('stack_id', $user->stack_id)
            ->whereIn('status', [StandupNoteStatus::Queued, StandupNoteStatus::Processing])
            ->exists();

        if ($pending) {
            throw ValidationException::withMessages([
                'standup' => ['A standup is already running. Please wait for it to finish.'],
            ]);
        }

        $periodStart = $this->periodStart($user);
        $activity = $this->collectStandupActivity->handle($user, $periodStart);

        return DB::transaction(function () use ($user, $periodStart, $activity): StandupNoteData {
            $note = StandupNote::query()->create([
                'public_id' => $this->generateStandupNotePublicId->handle(),
                'stack_id' => $user->stack_id,
                'user_id' => $user->id,
                'status' => StandupNoteStatus::Queued,
                'period_start' => $periodStart,
                'job_id' => (string) Str::uuid(),
            ]);

            if ($this->collectStandupActivity->isEmpty($activity)) {
                $note->update([
                    'status' => StandupNoteStatus::Completed,
                    'ran_at' => now(),
                    'pointers' => [[
                        'title' => 'No recent activity',
                        'detail' => 'Nothing changed on your assigned tasks since the last standup window.',
                    ]],
                ]);

                $this->broadcastUserChange->handle($user->id, 'standup', $note->public_id);

                return StandupNoteData::fromModel($note->refresh());
            }

            GenerateStandupNoteJob::dispatch($note->id, $user->id)
                ->onQueue('ai')
                ->afterCommit();

            $this->broadcastUserChange->handle($user->id, 'standup', $note->public_id);

            return StandupNoteData::fromModel($note);
        });
    }

    private function periodStart(User $user): CarbonInterface
    {
        $lastCompleted = StandupNote::query()
            ->where('user_id', $user->id)
            ->where('stack_id', $user->stack_id)
            ->where('status', StandupNoteStatus::Completed)
            ->whereNotNull('ran_at')
            ->orderByDesc('ran_at')
            ->value('ran_at');

        if ($lastCompleted !== null) {
            return CarbonImmutable::parse($lastCompleted);
        }

        return CarbonImmutable::now()->subDay();
    }
}
