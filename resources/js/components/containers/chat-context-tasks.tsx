import { ChatAddTask } from '@/components/containers/chat-add-task';
import { TaskAskAgentChips } from '@/components/containers/task-ask-agent-chips';
import InputError from '@/components/input-error';
import type { IUseChatTasksReturn } from '@/hooks/use-chat-tasks';
import { cn } from '@/lib/utils';

export interface IChatContextTasksProps {
    tasks: IUseChatTasksReturn;
    /** Only the person who started the chat changes what it is about. */
    canChange: boolean;
    /** What it says with no tasks, such as "the whole project." */
    emptyText: string;
    /** Each chip's title opens its task. */
    linkTasks?: boolean;
    className?: string;
}

/**
 * What a chat is about, in the task list's chat panel and the Ask tab: a chip
 * per task with its ×, and "+ Add task". With none, the agent works from the
 * whole container. A refused change says why under it.
 */
export function ChatContextTasks({
    tasks,
    canChange,
    emptyText,
    linkTasks = false,
    className,
}: IChatContextTasksProps) {
    if (!canChange && tasks.tasks.length === 0) {
        return null;
    }

    return (
        <div className={cn(tasks.isSaving && 'opacity-80', className)}>
            <p className="mb-1.5 text-xs font-semibold text-muted-foreground">
                About{' '}
                {tasks.tasks.length === 0 ? (
                    <span className="font-normal">{emptyText}</span>
                ) : null}
            </p>
            <TaskAskAgentChips
                tasks={tasks.tasks}
                onRemoveTask={canChange ? tasks.remove : undefined}
                linkTasks={linkTasks}
                trailing={
                    canChange ? (
                        <ChatAddTask
                            attachedPublicIds={tasks.tasks.map(
                                (task) => task.public_id,
                            )}
                            onAdd={tasks.add}
                        />
                    ) : null
                }
                className="max-h-24 overflow-y-auto"
            />
            <InputError message={tasks.error} className="mt-1" />
        </div>
    );
}
