<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum TaskActivityEvent: string
{
    case Created = 'created';
    case Deleted = 'deleted';
    case StatusChanged = 'status_changed';
    case ContainerMoved = 'container_moved';
    case SecondaryContainerAttached = 'secondary_container_attached';
    case SecondaryContainerDetached = 'secondary_container_detached';
    case SecondaryStatusChanged = 'secondary_status_changed';
    case SubtaskCreated = 'subtask_created';
    case SubtaskPromoted = 'subtask_promoted';
    case SubtaskReparented = 'subtask_reparented';
    case SubtasksStatusSynced = 'subtasks_status_synced';
}
