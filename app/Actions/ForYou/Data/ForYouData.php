<?php

namespace App\Actions\ForYou\Data;

use App\Actions\Activity\Data\ActivityData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Everything for the person in one list: what waits on them, their todos, and updates that are
 * only to read. A line that came with a todo is on that todo, never also an update.
 */
#[TypeScript]
class ForYouData extends Data
{
    /**
     * @param  array<int, ActivityData>  $needs  agents' questions and plans, newest first
     * @param  array<int, ForYouTodoData>  $todos  by deadline, or for Done the latest done first
     * @param  array<int, ActivityData>  $updates  newest first
     */
    public function __construct(
        #[DataCollectionOf(ActivityData::class)]
        public readonly array $needs,
        #[DataCollectionOf(ForYouTodoData::class)]
        public readonly array $todos,
        #[DataCollectionOf(ActivityData::class)]
        public readonly array $updates,
    ) {}
}
