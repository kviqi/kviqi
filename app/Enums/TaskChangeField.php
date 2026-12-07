<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A field of a task an agent may propose to change with `propose_task_changes`, in the order the
 * approval card lists them and approving applies them.
 */
#[TypeScript]
enum TaskChangeField: string
{
    case Type = 'type';
    case Priority = 'priority';
    case DueDate = 'due_date';
    case Assignee = 'assignee';
    case Status = 'status';
}
