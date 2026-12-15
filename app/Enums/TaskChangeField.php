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
    case Title = 'title';
    case Description = 'description';
    case Type = 'type';
    case Priority = 'priority';
    case Roi = 'roi';
    case DueDate = 'due_date';
    case TimeEstimate = 'time_estimate_minutes';
    case SprintPoints = 'sprint_points';
    case Team = 'team';
    case Tags = 'tags';
    case Assignee = 'assignee';
    case Stakeholders = 'stakeholders';
    case Status = 'status';
}
