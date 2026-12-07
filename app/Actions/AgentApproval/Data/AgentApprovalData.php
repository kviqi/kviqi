<?php

namespace App\Actions\AgentApproval\Data;

use App\Enums\AgentApprovalKind;
use App\Enums\AgentApprovalStatus;
use App\Enums\TaskChangeField;
use App\Models\AiApproval;
use App\Models\Container;
use App\Models\Task;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An approval as its requester sees it, built from the stored action, so it shows everything
 * approving runs. `subtasks` is set for `create_subtasks`, `from_status` and `to_status`
 * (status names) for `change_task_status`, and `tasks` for `create_tasks`. `task_title` is the
 * task's title when the change was proposed, null for `create_tasks` and `send_message`, which
 * act on no task.
 * `body` is the text of an `add_task_comment`, `send_message` or `send_email` approval (Markdown),
 * and `recipient` says where a `send_message` one goes (a chat's name or a person's) or the
 * addresses a `send_email` one goes to, joined with commas; a `send_email` one has `email_subject`.
 * A `create_routine` one has `routine`, the proposed routine in words, a `change_routine` one
 * `routine_change`, and a `save_project_file` one `file`, the file with the start of its text,
 * all for the approval's requester only (`AgentApprovalKind::isPrivateToRequester()`): anyone
 * else sees `private_note`, a neutral line such as "Proposed a routine for Mia" or "Proposed
 * saving a file for Mia", and no task, task title or result.
 * An `update_tasks` one has `task_changes`: each task it changes, with each field's before and
 * after in words, linking to the task only while the viewer can still see it.
 * `task` and `container` link to them only while the requester can still see them, so the card
 * never names a container its viewer cannot see. `created_tasks` lists the tasks an approved
 * `create_tasks` created that the requester can see. A pending approval past its expiry shows as `expired`.
 */
#[TypeScript]
class AgentApprovalData extends Data
{
    /**
     * @param  array<int, AgentApprovalSubtaskData>|null  $subtasks
     * @param  array<int, AgentApprovalSubtaskData>|null  $tasks  the tasks a `create_tasks` approval proposes, as stored
     * @param  array<int, AgentApprovalTaskData>|null  $created_tasks  null until a `create_tasks` approval is approved
     * @param  array<int, AgentApprovalTaskChangeData>|null  $task_changes  the tasks an `update_tasks` approval changes, and how
     * @param  string|null  $requester_name  the person who started the run, who decides it; null once they are gone
     * @param  bool  $can_decide  whether the viewer may decide it, as `AiApprovalPolicy::decide()` says; others in
     *                            a group chat see the card without its buttons
     */
    public function __construct(
        public readonly string $public_id,
        public readonly AgentApprovalKind $kind,
        public readonly AgentApprovalStatus $status,
        public readonly ?AgentApprovalTaskData $task,
        public readonly ?string $task_title,
        public readonly ?AgentApprovalContainerData $container,
        #[DataCollectionOf(AgentApprovalSubtaskData::class)]
        public readonly ?array $subtasks,
        #[DataCollectionOf(AgentApprovalSubtaskData::class)]
        public readonly ?array $tasks,
        #[DataCollectionOf(AgentApprovalTaskData::class)]
        public readonly ?array $created_tasks,
        #[DataCollectionOf(AgentApprovalTaskChangeData::class)]
        public readonly ?array $task_changes,
        public readonly ?string $from_status,
        public readonly ?string $to_status,
        public readonly ?string $body,
        public readonly ?string $recipient,
        public readonly ?string $email_subject,
        public readonly ?ProposedRoutineData $routine,
        public readonly ?ProposedRoutineChangeData $routine_change,
        public readonly ?ProposedFileData $file,
        public readonly ?ProposedOutsideCallData $outside_call,
        public readonly ?string $private_note,
        public readonly string $expires_at,
        public readonly ?string $decided_at,
        public readonly ?string $result_message,
        public readonly ?string $requester_name,
        public readonly bool $can_decide,
    ) {}

    /**
     * @param  AiApproval  $approval  with its `requester` loaded
     * @param  Task|null  $visibleTask  the approval's task, only when the requester may still see it
     * @param  bool  $canDecide  whether the viewer may decide it
     * @param  Container|null  $visibleContainer  a `create_tasks` approval's container, only when the requester may still see it
     * @param  list<Task>  $visibleCreatedTasks  the tasks it created that the requester may see, in the order they were created
     * @param  string|null  $privateNote  for a proposal only its requester may read, seen by anyone else: the neutral line they see instead
     * @param  array<string, Task>  $visibleTasks  tasks the viewer may see, by public id, to link an `update_tasks` approval's tasks to
     */
    public static function fromModel(AiApproval $approval, ?Task $visibleTask, bool $canDecide, ?Container $visibleContainer = null, array $visibleCreatedTasks = [], ?string $privateNote = null, array $visibleTasks = []): self
    {
        $isPrivate = $privateNote !== null;
        $action = $approval->action;
        $isStatusChange = $approval->kind === AgentApprovalKind::ChangeTaskStatus;
        $isCreateTasks = $approval->kind === AgentApprovalKind::CreateTasks;

        return new self(
            public_id: $approval->public_id,
            kind: $approval->kind,
            status: $approval->displayStatus(),
            task: $visibleTask !== null && ! $isPrivate ? new AgentApprovalTaskData(public_id: $visibleTask->public_id, title: $visibleTask->title) : null,
            task_title: isset($action['task']['title']) && ! $isPrivate ? (string) $action['task']['title'] : null,
            container: $isCreateTasks && $visibleContainer !== null
                ? new AgentApprovalContainerData(public_id: $visibleContainer->public_id, name: $visibleContainer->name)
                : null,
            subtasks: $approval->kind === AgentApprovalKind::CreateSubtasks ? self::proposedTasks($action['subtasks'] ?? []) : null,
            tasks: $isCreateTasks ? self::proposedTasks($action['tasks'] ?? []) : null,
            created_tasks: $isCreateTasks && $approval->created_task_public_ids !== null
                ? array_map(
                    fn (Task $task): AgentApprovalTaskData => new AgentApprovalTaskData(public_id: $task->public_id, title: $task->title),
                    $visibleCreatedTasks,
                )
                : null,
            task_changes: $approval->kind === AgentApprovalKind::UpdateTasks ? self::taskChanges($action['changes'] ?? [], $visibleTasks) : null,
            from_status: $isStatusChange ? (string) $action['from_status']['name'] : null,
            to_status: $isStatusChange ? (string) $action['to_status']['name'] : null,
            body: in_array($approval->kind, [AgentApprovalKind::AddTaskComment, AgentApprovalKind::SendMessage, AgentApprovalKind::SendEmail], true) ? (string) ($action['body'] ?? '') : null,
            recipient: match ($approval->kind) {
                AgentApprovalKind::SendMessage => (string) ($action['to']['name'] ?? ''),
                AgentApprovalKind::SendEmail => implode(', ', array_map('strval', (array) ($action['to'] ?? []))),
                default => null,
            },
            email_subject: $approval->kind === AgentApprovalKind::SendEmail ? (string) ($action['subject'] ?? '') : null,
            routine: ! $isPrivate && $approval->kind === AgentApprovalKind::CreateRoutine ? ProposedRoutineData::fromStored((array) ($action['summary'] ?? [])) : null,
            routine_change: ! $isPrivate && $approval->kind === AgentApprovalKind::ChangeRoutine ? ProposedRoutineChangeData::fromStored($action) : null,
            file: ! $isPrivate && $approval->kind === AgentApprovalKind::SaveProjectFile ? ProposedFileData::fromStored($action) : null,
            outside_call: ! $isPrivate && $approval->kind === AgentApprovalKind::OutsideTool ? ProposedOutsideCallData::fromStored($action) : null,
            private_note: $privateNote,
            expires_at: $approval->expires_at->toIso8601String(),
            decided_at: $approval->decided_at?->toIso8601String(),
            result_message: $isPrivate ? null : $approval->result_message,
            requester_name: $approval->requester?->name,
            can_decide: $canDecide,
        );
    }

    /**
     * @param  array<int, mixed>  $changes  as `ProposeAgentAction::taskChanges()` stores them
     * @param  array<string, Task>  $visibleTasks
     * @return list<AgentApprovalTaskChangeData>
     */
    private static function taskChanges(array $changes, array $visibleTasks): array
    {
        return array_values(array_map(function (mixed $entry) use ($visibleTasks): AgentApprovalTaskChangeData {
            $entry = (array) $entry;
            $visible = $visibleTasks[(string) ($entry['task']['public_id'] ?? '')] ?? null;

            return new AgentApprovalTaskChangeData(
                task: $visible !== null ? new AgentApprovalTaskData(public_id: $visible->public_id, title: $visible->title) : null,
                task_title: (string) ($entry['task']['title'] ?? ''),
                changes: array_values(array_filter(array_map(self::fieldChange(...), (array) ($entry['fields'] ?? [])))),
            );
        }, $changes));
    }

    /**
     * One stored field change, or null for a field kviqi no longer knows.
     */
    private static function fieldChange(mixed $field): ?ProposedTaskFieldChangeData
    {
        $field = (array) $field;
        $name = TaskChangeField::tryFrom((string) ($field['field'] ?? ''));

        return $name === null ? null : new ProposedTaskFieldChangeData(
            field: $name,
            from: isset($field['from']) ? (string) $field['from'] : null,
            to: isset($field['to']) ? (string) $field['to'] : null,
        );
    }

    /**
     * @param  array<int, array{title?: mixed, description?: mixed}>  $proposed
     * @return list<AgentApprovalSubtaskData>
     */
    private static function proposedTasks(array $proposed): array
    {
        return array_values(array_map(
            fn (array $task): AgentApprovalSubtaskData => new AgentApprovalSubtaskData(
                title: (string) ($task['title'] ?? ''),
                description: isset($task['description']) ? (string) $task['description'] : null,
            ),
            $proposed,
        ));
    }
}
