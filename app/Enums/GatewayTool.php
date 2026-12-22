<?php

namespace App\Enums;

/**
 * A kviqi tool an agent can call through the tool gateway while a run is active.
 */
enum GatewayTool: string
{
    case ListContainers = 'list_containers';
    case ListTasks = 'list_tasks';
    case ListTags = 'list_tags';
    case GetTask = 'get_task';
    case ListSubtasks = 'list_subtasks';
    case ListTaskComments = 'list_task_comments';
    case GetContainer = 'get_container';
    case GetProject = 'get_project';
    case ReadProjectChat = 'read_project_chat';
    case SearchWorkspace = 'search_workspace';
    case AddTaskComment = 'add_task_comment';
    case SendMessage = 'send_message';
    case ReadConversation = 'read_conversation';
    case ScheduleFollowUp = 'schedule_follow_up';
    case ProposeSubtasks = 'propose_subtasks';
    case ProposeTasks = 'propose_tasks';
    case ChangeTaskStatus = 'change_task_status';
    case ProposeTaskChanges = 'propose_task_changes';
    case SendEmail = 'send_email';
    case ListRoutineTemplates = 'list_routine_templates';
    case ListRoutines = 'list_routines';
    case GetRoutine = 'get_routine';
    case ProposeRoutine = 'propose_routine';
    case ProposeRoutineChange = 'propose_routine_change';
    case AskOnTask = 'ask_on_task';
    case ListProjectFiles = 'list_project_files';
    case GetProjectFile = 'get_project_file';
    case SearchProjectFiles = 'search_project_files';
    case ReadProjectFile = 'read_project_file';
    case SaveProjectFile = 'save_project_file';
    case RequestGreptileReview = 'request_greptile_review';

    /**
     * What the tool does for a run that has no grant of its own (`AiRun::$tool_modes`): tools
     * that change tasks, add tasks or save files propose, sending email is off (only a
     * routine's grant turns it on), and the rest act. Those that always ask first, or never can, are
     * capped in `AiRun::toolMode()`.
     */
    public function defaultMode(): RoutinePermission
    {
        return match ($this) {
            self::ProposeSubtasks, self::ProposeTasks, self::ChangeTaskStatus, self::ProposeTaskChanges, self::SaveProjectFile => RoutinePermission::AskFirst,
            self::SendEmail => RoutinePermission::Off,
            default => RoutinePermission::DoIt,
        };
    }

    /**
     * The tools for routines: reading the person's routines and proposing new ones or changes.
     * Only general agents get them, and never a routine's own run.
     */
    public function isRoutineTool(): bool
    {
        return in_array($this, [self::ListRoutineTemplates, self::ListRoutines, self::GetRoutine, self::ProposeRoutine, self::ProposeRoutineChange], true);
    }

    /**
     * The tools a planning run has (`AgentRunPurpose::Plan`): it reads, and comments on its
     * task, and changes nothing else.
     */
    public function isForPlanning(): bool
    {
        return in_array($this, [
            self::ListContainers, self::ListTasks, self::ListTags,
            self::GetTask, self::ListSubtasks, self::ListTaskComments, self::GetContainer, self::GetProject,
            self::ReadProjectChat, self::SearchWorkspace, self::ReadConversation, self::AddTaskComment,
            self::ListProjectFiles, self::GetProjectFile, self::SearchProjectFiles, self::ReadProjectFile,
        ], true);
    }

    /**
     * Whether the tool always needs approval, whatever a grant says: routines are never made or
     * changed by an agent on its own, and neither are several tasks' priority, due date,
     * assignee or type at once, which a routine's "Do it" for statuses never covered.
     */
    public function alwaysAsksFirst(): bool
    {
        return in_array($this, [self::ProposeRoutine, self::ProposeRoutineChange, self::ProposeTaskChanges], true);
    }

    /**
     * Whether the tool has no approval card, so a grant that asks first turns it off: Greptile
     * starts its review at once, and a routine may ask for one only when its Comment is "Do it".
     */
    public function cannotAskFirst(): bool
    {
        return $this === self::RequestGreptileReview;
    }

    /**
     * The names of these tools, as a run token and its manifest list them.
     *
     * @param  list<self>  $tools
     * @return list<string>
     */
    public static function values(array $tools): array
    {
        return array_map(fn (self $tool): string => $tool->value, $tools);
    }
}
