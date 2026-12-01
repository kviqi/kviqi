<?php

namespace App\Actions\ForYou\Data;

use App\Actions\Activity\Data\ActivityData;
use App\Actions\Todo\Data\TodoData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A todo on the For you page, with the line it came with, such as an agent's "finished" line, so
 * the two show as one row that is unread until the person opens it.
 */
#[TypeScript]
class ForYouTodoData extends Data
{
    public function __construct(
        public readonly TodoData $todo,
        public readonly ?ActivityData $activity,
    ) {}
}
