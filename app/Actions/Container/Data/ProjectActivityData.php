<?php

namespace App\Actions\Container\Data;

use App\Actions\Task\Data\TaskAssigneeData;
use App\Enums\StatusType;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One thing that happened lately on a project, and what it happened to: its
 * subject. A new source, such as files or chat, adds a kind and a subject kind.
 */
#[TypeScript]
class ProjectActivityData extends Data
{
    /**
     * @param  'created'|'status_changed'|'commented'|'noted'|'added_file'  $kind  `noted` is a note posted on the notice board
     * @param  TaskAssigneeData|null  $actor  who did it, a person or an agent; null when nobody did, such as a console command
     * @param  TaskAssigneeData|null  $on_behalf_of  who started the agent that did it
     * @param  'task'|'note'|'file'  $subject_kind
     * @param  string  $subject_label  a task's title, the start of a note, or a file's name
     * @param  string|null  $status_name  the status a task moved to
     */
    public function __construct(
        #[LiteralTypeScriptType("'created' | 'status_changed' | 'commented' | 'noted' | 'added_file'")]
        public readonly string $kind,
        public readonly ?TaskAssigneeData $actor,
        #[LiteralTypeScriptType("'task' | 'note' | 'file'")]
        public readonly string $subject_kind,
        public readonly string $subject_public_id,
        public readonly string $subject_label,
        public readonly string $at,
        public readonly ?string $status_name = null,
        public readonly ?StatusType $status_type = null,
        public readonly ?TaskAssigneeData $on_behalf_of = null,
    ) {}
}
