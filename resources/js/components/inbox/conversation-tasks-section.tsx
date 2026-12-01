import { Link, usePage } from '@inertiajs/react';
import { Skeleton } from '@/components/ui/skeleton';
import type { TConversationTaskData } from '@/lib/conversation-helpers';
import { cn } from '@/lib/utils';
import { show as showTask } from '@/routes/tasks';

export interface IConversationTasksSectionProps {
    /** "chat" or "conversation", for the heading and the empty state. */
    place: string;
}

interface IConversationTasksPageProps {
    conversation_tasks?: TConversationTaskData[];
    [key: string]: unknown;
}

/** Done and closed tasks show muted and struck through. */
function isFinished(task: TConversationTaskData): boolean {
    return task.status.type === 'done' || task.status.type === 'closed';
}

/**
 * "Tasks from this chat": the latest tasks made from this conversation that
 * you can see, each with its status, linking to the task.
 */
export function ConversationTasksSection({
    place,
}: IConversationTasksSectionProps) {
    const tasks =
        usePage<IConversationTasksPageProps>().props.conversation_tasks;

    return (
        <section className="space-y-2">
            <h3 className="text-[13px] font-semibold text-foreground/80">
                Tasks from this {place}
            </h3>
            {tasks === undefined ? (
                <div className="space-y-2" aria-hidden>
                    <Skeleton className="h-5 w-full" />
                    <Skeleton className="h-5 w-2/3" />
                </div>
            ) : tasks.length === 0 ? (
                <p className="text-xs leading-relaxed text-muted-foreground">
                    Tasks you make from this {place} show up here.
                </p>
            ) : (
                <ul className="-mx-2 space-y-0.5">
                    {tasks.map((task) => (
                        <li key={task.public_id}>
                            <Link
                                href={showTask(task.public_id)}
                                className="flex min-h-9 items-center gap-2 rounded-md px-2 py-1.5 hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                            >
                                <span
                                    aria-hidden
                                    className="size-2 shrink-0 rounded-full bg-muted-foreground"
                                    style={
                                        task.status.color
                                            ? {
                                                  backgroundColor:
                                                      task.status.color,
                                              }
                                            : undefined
                                    }
                                />
                                <span
                                    className={cn(
                                        'min-w-0 flex-1 truncate',
                                        isFinished(task) &&
                                            'text-muted-foreground line-through',
                                    )}
                                >
                                    {task.title}
                                </span>
                                <span className="shrink-0 text-xs text-muted-foreground">
                                    {task.status.name}
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
