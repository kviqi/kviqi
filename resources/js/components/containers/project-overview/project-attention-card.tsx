import { Link } from '@inertiajs/react';
import { PageCard } from '@/components/page-card';
import { RelativeTime } from '@/components/relative-time';
import { useNow } from '@/hooks/use-now';
import { formatTaskDueDate } from '@/lib/dates';
import { show as showTask } from '@/routes/tasks';

type TAttentionTask = App.Actions.Container.Data.ProjectAttentionTaskData;

interface IProjectAttentionCardProps {
    tasks: TAttentionTask[];
}

/** Tasks past their due date, then tasks in progress with no change for a week. */
export function ProjectAttentionCard({ tasks }: IProjectAttentionCardProps) {
    const now = useNow();

    return (
        <PageCard title="Needs attention">
            {tasks.length === 0 ? (
                <p className="mt-3 text-sm text-muted-foreground">
                    Nothing is overdue or stuck.
                </p>
            ) : (
                <ul className="mt-2">
                    {tasks.map((task) => (
                        <li
                            key={task.public_id}
                            className="border-t border-border py-2.5 first:border-t-0"
                        >
                            <Link
                                href={showTask.url(task.public_id)}
                                className="block truncate text-sm font-medium hover:underline"
                            >
                                {task.title}
                            </Link>
                            <span className="text-[12.5px] text-muted-foreground">
                                {task.reason === 'overdue' && task.due_date ? (
                                    <span className="font-medium text-destructive">
                                        Due{' '}
                                        {formatTaskDueDate(task.due_date, now)}
                                    </span>
                                ) : (
                                    <>
                                        In progress, no change since{' '}
                                        <RelativeTime value={task.updated_at} />
                                    </>
                                )}
                            </span>
                        </li>
                    ))}
                </ul>
            )}
        </PageCard>
    );
}
