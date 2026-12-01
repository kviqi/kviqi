<?php

namespace App\Actions\Standup\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class StandupDashboardData extends Data
{
    /**
     * @param  DataCollection<int, StandupNoteData>  $notes
     */
    public function __construct(
        public readonly bool $enabled,
        public readonly bool $can_run,
        public readonly bool $has_api_key,
        public readonly bool $can_manage_settings,
        public readonly ?string $last_ran_at,
        public readonly ?StandupNoteData $pending,
        #[DataCollectionOf(StandupNoteData::class)]
        public readonly DataCollection $notes,
    ) {}
}
