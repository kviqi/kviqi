<?php

namespace App\Actions\AgentApproval\Helpers;

use App\Actions\Shared\Helpers\EscapeMarkdown;
use App\Enums\AgentApprovalKind;
use App\Enums\AgentApprovalStatus;
use App\Enums\RoutineChangeProposal;
use App\Models\AiApproval;
use Illuminate\Support\Str;

/**
 * The short Markdown lines an approval posts in the conversation. They name the change only,
 * with the task title and status names escaped, and never carry text the agent wrote: the
 * approval card shows the full stored action. In a conversation others share (`private`
 * false), a routine or file proposal says only whose it is. Proposed tasks are only counted, since everyone
 * in a chat reads the line and the card shows the container only to those who can see it.
 */
class DescribeAgentApproval
{
    /**
     * For example `Proposed 3 subtasks on "Task"`, `Proposed moving "Task" to Done`,
     * `Proposed changing 3 tasks` or `Proposed 3 tasks`.
     */
    public function proposal(AiApproval $approval, bool $private = true): string
    {
        return 'Proposed '.$this->describe($approval, done: false, private: $private);
    }

    /**
     * How a decision went, or null when there is nothing to say, as for an expired approval.
     */
    public function outcome(AiApproval $approval, bool $private = true): ?string
    {
        return match ($approval->status) {
            AgentApprovalStatus::Approved => 'Done: '.$this->describe($approval, done: true, private: $private).'.',
            AgentApprovalStatus::Failed => $private || ! $approval->kind->isPrivateToRequester()
                ? 'Failed: '.EscapeMarkdown::text((string) $approval->result_message)
                : 'Failed: '.$this->describe($approval, done: false, private: false).'.',
            AgentApprovalStatus::Denied => 'Denied: '.$this->describe($approval, done: false, private: $private).'.',
            AgentApprovalStatus::Pending, AgentApprovalStatus::Expired => null,
        };
    }

    /**
     * The change, as proposed (`3 subtasks on "Task"`, `moving "Task" to Done`, `changing 3 tasks`,
     * `3 tasks`, `a comment on "Task"`, `a message to Name`) or as done (`created 3 subtasks
     * on "Task"`, `moved "Task" to Done`, `changed 3 tasks`, `created 3 tasks`, `posted a comment
     * on "Task"`, `sent a message to Name`). Tasks created from an edited list are counted as created.
     */
    private function describe(AiApproval $approval, bool $done, bool $private = true): string
    {
        $action = $approval->action;

        if (! $private && $approval->kind->isPrivateToRequester()) {
            return $this->inNeutralWords($approval, $done);
        }

        if ($approval->kind === AgentApprovalKind::SaveProjectFile) {
            $place = ' to '.EscapeMarkdown::text((string) ($action['container']['name'] ?? ''));
            $name = '"'.EscapeMarkdown::text((string) ($action['name'] ?? '')).'"';

            return isset($action['file']['id'])
                ? ($done ? 'saved ' : 'saving ').'a new version of '.$name
                : ($done ? 'saved ' : 'saving ').$name.$place;
        }

        if ($approval->kind === AgentApprovalKind::OutsideTool) {
            return ($done ? 'called ' : 'calling ').EscapeMarkdown::text((string) ($action['tool'] ?? '')).' on '.EscapeMarkdown::text((string) ($action['connection']['name'] ?? ''));
        }

        if ($approval->kind === AgentApprovalKind::CreateTasks) {
            $count = $done && $approval->created_task_public_ids !== null
                ? count($approval->createdTaskPublicIds())
                : count($action['tasks'] ?? []);

            return ($done ? 'created ' : '').$count.' '.Str::plural('task', $count);
        }

        if ($approval->kind === AgentApprovalKind::CreateRoutine) {
            $summary = (array) ($action['summary'] ?? []);

            return ($done ? 'made ' : '').'a routine: '.EscapeMarkdown::text((string) ($summary['name'] ?? '')).', '
                .EscapeMarkdown::text((string) ($summary['schedule_description'] ?? ''));
        }

        if ($approval->kind === AgentApprovalKind::ChangeRoutine) {
            $change = RoutineChangeProposal::tryFrom((string) ($action['change'] ?? '')) ?? RoutineChangeProposal::Update;

            return $change->verb($done).' the routine '.EscapeMarkdown::text((string) ($action['routine']['name'] ?? ''));
        }

        if ($approval->kind === AgentApprovalKind::SendEmail) {
            $to = array_values((array) ($action['to'] ?? []));
            $more = count($to) > 1 ? ' and '.(count($to) - 1).' more' : '';

            return ($done ? 'sent ' : '').'an email to '.EscapeMarkdown::text((string) ($to[0] ?? '')).$more;
        }

        if ($approval->kind === AgentApprovalKind::SendMessage) {
            return ($done ? 'sent ' : '').'a message to '.EscapeMarkdown::text((string) ($action['to']['name'] ?? ''));
        }

        if ($approval->kind === AgentApprovalKind::UpdateTasks) {
            $changes = array_values((array) ($action['changes'] ?? []));
            $count = count($changes);
            $what = $count === 1
                ? '"'.EscapeMarkdown::text((string) ($changes[0]['task']['title'] ?? '')).'"'
                : $count.' '.Str::plural('task', $count);

            return ($done ? 'changed ' : 'changing ').$what;
        }

        $taskTitle = '"'.EscapeMarkdown::text((string) $action['task']['title']).'"';

        if ($approval->kind === AgentApprovalKind::AddTaskComment) {
            return ($done ? 'posted ' : '').'a comment on '.$taskTitle;
        }

        if ($approval->kind === AgentApprovalKind::CreateSubtasks) {
            $count = count($action['subtasks'] ?? []);

            return ($done ? 'created ' : '').$count.' '.Str::plural('subtask', $count).' on '.$taskTitle;
        }

        return ($done ? 'moved ' : 'moving ').$taskTitle.' to '.EscapeMarkdown::text((string) $action['to_status']['name']);
    }

    /**
     * A routine, file or outside-tool proposal as anyone but its requester may read it, without
     * what it proposes: "a routine for Mia", "pausing a routine of Mia's", "saving a file for Mia",
     * "using a connected service for Mia".
     */
    public function inNeutralWords(AiApproval $approval, bool $done = false): string
    {
        $owner = EscapeMarkdown::text((string) $approval->loadMissing('requester')->requester?->name);

        if ($approval->kind === AgentApprovalKind::SaveProjectFile) {
            return ($done ? 'saved ' : 'saving ')."a file for {$owner}";
        }

        if ($approval->kind === AgentApprovalKind::CreateRoutine) {
            return ($done ? 'made ' : '')."a routine for {$owner}";
        }

        if ($approval->kind === AgentApprovalKind::OutsideTool) {
            return ($done ? 'used ' : 'using ')."a connected service for {$owner}";
        }

        $change = RoutineChangeProposal::tryFrom((string) ($approval->action['change'] ?? '')) ?? RoutineChangeProposal::Update;

        return $change->verb($done)." a routine of {$owner}'s";
    }
}
