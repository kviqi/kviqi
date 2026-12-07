<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an agent asks the person who started its run to approve.
 */
#[TypeScript]
enum AgentApprovalKind: string
{
    case CreateSubtasks = 'create_subtasks';
    case ChangeTaskStatus = 'change_task_status';
    /** Changes to several tasks' status, priority, due date, assignee or type, in one card. */
    case UpdateTasks = 'update_tasks';
    case CreateTasks = 'create_tasks';
    case AddTaskComment = 'add_task_comment';
    case SendMessage = 'send_message';
    case SendEmail = 'send_email';
    case CreateRoutine = 'create_routine';
    case ChangeRoutine = 'change_routine';
    case SaveProjectFile = 'save_project_file';
    /** A call to a tool of an outside MCP server (a connection), from a run on an API machine. */
    case OutsideTool = 'outside_tool';

    /**
     * The gateway tool that proposes it, whose mode for the run decides whether it may still be
     * done; null for an outside tool, whose mode is its connection's.
     */
    public function gatewayTool(): ?GatewayTool
    {
        return match ($this) {
            self::CreateSubtasks => GatewayTool::ProposeSubtasks,
            self::ChangeTaskStatus => GatewayTool::ChangeTaskStatus,
            self::UpdateTasks => GatewayTool::ProposeTaskChanges,
            self::CreateTasks => GatewayTool::ProposeTasks,
            self::AddTaskComment => GatewayTool::AddTaskComment,
            self::SendMessage => GatewayTool::SendMessage,
            self::SendEmail => GatewayTool::SendEmail,
            self::CreateRoutine => GatewayTool::ProposeRoutine,
            self::ChangeRoutine => GatewayTool::ProposeRoutineChange,
            self::SaveProjectFile => GatewayTool::SaveProjectFile,
            self::OutsideTool => null,
        };
    }

    /**
     * Whether it makes or changes a routine, whose settings only its owner should read.
     */
    public function isAboutRoutines(): bool
    {
        return $this === self::CreateRoutine || $this === self::ChangeRoutine;
    }

    /**
     * Whether only its requester may read what it proposes: a routine's settings, a file's name,
     * place and contents, or what is sent to an outside service. Anyone else who sees the card or
     * its line sees a neutral line.
     */
    public function isPrivateToRequester(): bool
    {
        return $this->isAboutRoutines() || $this === self::SaveProjectFile || $this === self::OutsideTool;
    }
}
