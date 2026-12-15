<?php

namespace App\Actions\ForYou\Data;

use App\Actions\Todo\Data\TodoData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One list of the For you page: tasks that changed, one row each, and the person's own todos.
 */
#[TypeScript]
class ForYouData extends Data
{
    /**
     * @param  array<int, ForYouGroupData>  $groups  newest change first
     * @param  array<int, TodoData>  $todos  by deadline, Later by reminder, Done the latest done first
     */
    public function __construct(
        #[DataCollectionOf(ForYouGroupData::class)]
        public readonly array $groups,
        #[DataCollectionOf(TodoData::class)]
        public readonly array $todos,
    ) {}
}
