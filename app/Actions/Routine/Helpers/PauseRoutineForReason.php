<?php

namespace App\Actions\Routine\Helpers;

use App\Enums\RoutineChangeKind;
use App\Enums\RoutineStatus;
use App\Models\AiRoutine;
use Illuminate\Support\Str;

class PauseRoutineForReason
{
    public function __construct(
        private readonly RecordRoutineChange $recordRoutineChange,
        private readonly NotifyRoutineOwner $notifyRoutineOwner,
    ) {}

    /**
     * Pause an active routine on kviqi's own account, with the reason in plain words, log it and
     * tell the owner. A routine someone paused or changed meanwhile is left alone.
     */
    public function handle(AiRoutine $routine, string $reason): void
    {
        $paused = AiRoutine::query()
            ->withoutGlobalScope('stack')
            ->whereKey($routine->id)
            ->where('status', RoutineStatus::Active)
            ->update(['status' => RoutineStatus::Paused, 'paused_reason' => $reason, 'next_run_at' => null]);

        if ($paused === 0) {
            return;
        }

        $this->recordRoutineChange->handle($routine, null, RoutineChangeKind::Paused, ['reason' => $reason]);
        $this->notifyRoutineOwner->handle($routine, 'I paused the routine “'.Str::squish($routine->name)."”. {$reason}");
    }
}
