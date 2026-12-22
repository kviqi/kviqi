<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A kind of action a routine's run can take besides reading, each with its own `RoutinePermission`.
 */
#[TypeScript]
enum RoutineAction: string
{
    case Comment = 'comment';
    case Tasks = 'tasks';
    case Statuses = 'statuses';
    case Chat = 'chat';
    case Email = 'email';
    case Files = 'files';

    /**
     * The gateway tools this action's permission governs.
     *
     * @return list<GatewayTool>
     */
    public function gatewayTools(): array
    {
        return match ($this) {
            self::Comment => [GatewayTool::AddTaskComment, GatewayTool::RequestGreptileReview],
            self::Tasks => [GatewayTool::ProposeTasks, GatewayTool::ProposeSubtasks],
            self::Statuses => [GatewayTool::ChangeTaskStatus, GatewayTool::ProposeTaskChanges],
            self::Chat => [GatewayTool::SendMessage],
            self::Email => [GatewayTool::SendEmail],
            self::Files => [GatewayTool::SaveProjectFile],
        };
    }

    /**
     * The action whose permission governs this gateway tool, or null for a tool no permission governs.
     */
    public static function forTool(GatewayTool $tool): ?self
    {
        foreach (self::cases() as $action) {
            if (in_array($tool, $action->gatewayTools(), true)) {
                return $action;
            }
        }

        return null;
    }

    /**
     * Whether the action changes tasks or files, so it needs a scope to act in.
     */
    public function needsScope(): bool
    {
        return ! in_array($this, [self::Chat, self::Email], true);
    }

    /**
     * What the action does, in words, for a routine's prompt.
     */
    public function describe(): string
    {
        return match ($this) {
            self::Comment => 'comment on tasks in the scope (and, only when that happens straight away, ask Greptile to review their pull requests with request_greptile_review)',
            self::Tasks => 'create tasks and subtasks in the scope',
            self::Statuses => 'change the status of tasks in the scope (proposing changes to their title, description, tags, priority, due date, assignees or other fields with propose_task_changes always becomes an approval card)',
            self::Chat => 'post in channels the owner is in, or message a person in the stack',
            self::Email => 'send emails you write yourself, with send_email',
            self::Files => 'save Markdown and text files to the scope with save_project_file, such as a report you wrote',
        };
    }
}
