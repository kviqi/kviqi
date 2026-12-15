<?php

namespace App\Actions\ForYou\Data;

use App\Actions\Activity\Data\ActivityData;
use App\Actions\Todo\Data\TodoCommentSummaryData;
use App\Actions\Todo\Data\TodoTaskSummaryData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One row of the For you inbox: a task and everything the person was told about it, as one.
 */
#[TypeScript]
class ForYouGroupData extends Data
{
    /**
     * @param  string  $key  the newest line's id, which the row's actions take
     * @param  TodoTaskSummaryData|null  $task  null for a line no longer about a task
     * @param  array<int, ActivityData>  $lines  newest first
     * @param  int  $unread_count  lines the person has not read
     * @param  bool  $needs_you  an agent waits on the person's answer or decision on the task
     * @param  TodoCommentSummaryData|null  $result  the newest result an agent posted on the task
     * @param  string|null  $remind_at  when a row put off until later comes back
     */
    public function __construct(
        public readonly string $key,
        public readonly ?TodoTaskSummaryData $task,
        #[DataCollectionOf(ActivityData::class)]
        public readonly array $lines,
        public readonly int $unread_count,
        public readonly bool $needs_you,
        public readonly ?TodoCommentSummaryData $result,
        public readonly ?string $remind_at,
        public readonly string $updated_at,
    ) {}
}
