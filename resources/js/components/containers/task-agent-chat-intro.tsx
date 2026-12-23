import { TaskAskAgentStarters } from '@/components/containers/task-ask-agent-starters';
import type { TContainerData } from '@/components/containers/types';

export interface ITaskAgentChatIntroProps {
    agentName: string;
    /** How many tasks the chat is about; none means the whole container. */
    taskCount: number;
    containerType: TContainerData['type'];
    disabled?: boolean;
    /** Fills the message box with a starter question. */
    onPickStarter(prompt: string): void;
}

/**
 * What a chat with the agent shows before its first message: what the agent
 * works from, and starter questions.
 */
export function TaskAgentChatIntro({
    agentName,
    taskCount,
    containerType,
    disabled,
    onPickStarter,
}: ITaskAgentChatIntroProps) {
    return (
        <div className="flex min-h-0 flex-1 flex-col overflow-y-auto px-4 py-5 sm:px-5">
            <div className="my-auto flex flex-col gap-4">
                <div className="space-y-1.5">
                    <h2 className="text-xl leading-snug font-bold tracking-tight">
                        What should {agentName} do?
                    </h2>
                    <p className="text-sm leading-normal text-muted-foreground">
                        {workingFrom(taskCount, containerType)} Anything it
                        wants to change comes to you first, and only you two see
                        this chat.
                    </p>
                </div>
                <TaskAskAgentStarters
                    disabled={disabled}
                    onPick={onPickStarter}
                />
            </div>
        </div>
    );
}

/** What the agent works from: the tasks you picked, or everything here. */
function workingFrom(
    taskCount: number,
    containerType: TContainerData['type'],
): string {
    if (taskCount === 0) {
        return `It works from the whole ${containerType}. Select tasks to ask about just those.`;
    }

    return taskCount === 1
        ? 'It has the task you selected.'
        : `It has the ${taskCount} tasks you selected.`;
}
