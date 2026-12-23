import { useState } from 'react';
import { ChatAddTask } from '@/components/containers/chat-add-task';
import { TaskAskAgentChips } from '@/components/containers/task-ask-agent-chips';
import type { TContainerData } from '@/components/containers/types';
import InputError from '@/components/input-error';
import type { IUseChatTasksReturn } from '@/hooks/use-chat-tasks';
import { cn } from '@/lib/utils';

/** How many tasks show before "+2" stands for the rest. */
const COLLAPSED_COUNT = 2;

export interface IChatPanelTasksProps {
    tasks: IUseChatTasksReturn;
    /** Only the person who started the chat changes what it is about. */
    canChange: boolean;
    containerType: TContainerData['type'];
}

/**
 * What the panel's chat is about, on one row inside its message box: the
 * first tasks, "+2" that shows the rest, and a button to add one. With none,
 * the agent works from the whole container.
 */
export function ChatPanelTasks({
    tasks,
    canChange,
    containerType,
}: IChatPanelTasksProps) {
    const [isExpanded, setIsExpanded] = useState(false);
    const count = tasks.tasks.length;

    if (!canChange && count === 0) {
        return null;
    }

    const canCollapse = count > COLLAPSED_COUNT;
    const shown = isExpanded
        ? tasks.tasks
        : tasks.tasks.slice(0, COLLAPSED_COUNT);

    return (
        <div
            className={cn(
                'basis-full px-2.5 pt-2.5',
                tasks.isSaving && 'opacity-80',
            )}
        >
            <TaskAskAgentChips
                tasks={shown}
                onRemoveTask={canChange ? tasks.remove : undefined}
                chipClassName="border-transparent bg-muted"
                className={
                    isExpanded ? 'max-h-24 overflow-y-auto' : 'flex-nowrap'
                }
                trailing={
                    canChange || canCollapse ? (
                        <>
                            {count === 0 ? (
                                <span className="self-center pl-1 text-[12.5px] text-muted-foreground">
                                    About the whole {containerType}
                                </span>
                            ) : null}
                            {canCollapse ? (
                                <button
                                    type="button"
                                    aria-expanded={isExpanded}
                                    aria-label={
                                        isExpanded
                                            ? 'Show fewer tasks'
                                            : `Show ${count - COLLAPSED_COUNT} more`
                                    }
                                    onClick={() => setIsExpanded(!isExpanded)}
                                    className="inline-flex h-7 items-center rounded-[7px] bg-muted px-2 text-[12.5px] font-semibold hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none pointer-coarse:h-9"
                                >
                                    {isExpanded
                                        ? 'Less'
                                        : `+${count - COLLAPSED_COUNT}`}
                                </button>
                            ) : null}
                            {canChange ? (
                                <ChatAddTask
                                    isIconOnly
                                    attachedPublicIds={tasks.tasks.map(
                                        (task) => task.public_id,
                                    )}
                                    onAdd={tasks.add}
                                />
                            ) : null}
                        </>
                    ) : null
                }
            />
            <InputError message={tasks.error} className="mt-1" />
        </div>
    );
}
