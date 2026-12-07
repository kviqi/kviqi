<?php

namespace App\Actions\Task\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a bulk change or delete did: how many of the selected tasks it changed. For assignees,
 * tags, adding to a list and moving, tasks that already were as asked are not counted; a
 * status, type, due date, priority or points change counts every selected task.
 */
#[TypeScript]
class BulkTasksResultData extends Data
{
    public function __construct(
        public readonly int $changed,
    ) {}
}
