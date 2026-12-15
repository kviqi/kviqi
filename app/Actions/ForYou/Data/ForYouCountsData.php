<?php

namespace App\Actions\ForYou\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How much each For you list holds, for the sidebar. Tasks count once however many lines they have.
 */
#[TypeScript]
class ForYouCountsData extends Data
{
    /**
     * @param  int  $inbox  tasks in the inbox
     * @param  int  $inbox_new  tasks in the inbox with something the person has not read
     * @param  int  $later  tasks and todos put off until later
     * @param  int  $todos  open todos that are not put off
     * @param  array<int, ForYouProjectCountData>  $projects  projects with tasks in the inbox, most first
     * @param  string|null  $next_reminder_at  when the next task or todo put off comes back, so an open page can refresh then
     */
    public function __construct(
        public readonly int $inbox,
        public readonly int $inbox_new,
        public readonly int $later,
        public readonly int $todos,
        #[DataCollectionOf(ForYouProjectCountData::class)]
        public readonly array $projects,
        public readonly ?string $next_reminder_at = null,
    ) {}
}
