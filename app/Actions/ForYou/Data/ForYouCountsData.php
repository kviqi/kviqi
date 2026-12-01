<?php

namespace App\Actions\ForYou\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How much each For you view holds, for the sidebar. Todo counts are open todos only. Unread is
 * the shared `activity_unread_count`.
 */
#[TypeScript]
class ForYouCountsData extends Data
{
    /**
     * @param  int  $everything  what waits on the person, their open todos and their updates
     * @param  int  $todos  open todos that are not snoozed
     * @param  array<int, ForYouProjectCountData>  $projects  projects with open todos, most first
     */
    public function __construct(
        public readonly int $everything,
        public readonly int $needs_you,
        public readonly int $todos,
        public readonly int $today,
        public readonly int $upcoming,
        public readonly int $no_date,
        public readonly int $people,
        public readonly int $agents,
        #[DataCollectionOf(ForYouProjectCountData::class)]
        public readonly array $projects,
    ) {}
}
