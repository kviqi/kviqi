<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What one bulk update changes on every selected task.
 */
#[TypeScript]
enum BulkTaskChange: string
{
    case Status = 'status';
    case Type = 'type';
    case Assignees = 'assignees';
    case DueDate = 'due_date';
    case Priority = 'priority';
    case Tags = 'tags';
    case Points = 'points';
    case Move = 'move';
    case AddToContainer = 'add_to_container';
}
