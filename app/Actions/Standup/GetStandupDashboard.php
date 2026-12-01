<?php

namespace App\Actions\Standup;

use App\Actions\Standup\Data\StandupDashboardData;
use App\Actions\Standup\Data\StandupNoteData;
use App\Enums\StandupNoteStatus;
use App\Models\StackAiSetting;
use App\Models\StandupNote;
use App\Models\User;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\DataCollection;

class GetStandupDashboard
{
    public const int HISTORY_DAYS = 7;

    public function __construct(
        private readonly FailStuckStandupNotes $failStuckStandupNotes,
    ) {}

    /**
     * Return standup widget data for the authenticated user.
     */
    public function handle(User $user): StandupDashboardData
    {
        $this->failStuckStandupNotes->handle($user);

        $settings = $user->hasStack()
            ? StackAiSetting::query()->where('stack_id', $user->stack_id)->first()
            : null;

        $enabled = (bool) ($settings?->enabled);
        $hasApiKey = (bool) ($settings?->hasApiKey());

        $notes = StandupNote::query()
            ->where('user_id', $user->id)
            ->where('stack_id', $user->stack_id)
            ->whereIn('status', [StandupNoteStatus::Completed, StandupNoteStatus::Failed])
            ->where('created_at', '>=', now()->subDays(self::HISTORY_DAYS))
            ->orderByDesc('created_at')
            ->limit(30)
            ->get()
            ->map(fn (StandupNote $note): StandupNoteData => StandupNoteData::fromModel($note));

        $pending = StandupNote::query()
            ->where('user_id', $user->id)
            ->where('stack_id', $user->stack_id)
            ->whereIn('status', [StandupNoteStatus::Queued, StandupNoteStatus::Processing])
            ->orderByDesc('created_at')
            ->first();

        $lastRanAt = StandupNote::query()
            ->where('user_id', $user->id)
            ->where('stack_id', $user->stack_id)
            ->where('status', StandupNoteStatus::Completed)
            ->whereNotNull('ran_at')
            ->orderByDesc('ran_at')
            ->value('ran_at');

        return new StandupDashboardData(
            enabled: $enabled,
            can_run: $enabled && $hasApiKey,
            has_api_key: $hasApiKey,
            can_manage_settings: $user->is_admin || $user->isStackAdmin(),
            last_ran_at: $lastRanAt !== null
                ? CarbonImmutable::parse($lastRanAt)->toIso8601String()
                : null,
            pending: $pending !== null ? StandupNoteData::fromModel($pending) : null,
            notes: StandupNoteData::collect($notes, DataCollection::class),
        );
    }
}
