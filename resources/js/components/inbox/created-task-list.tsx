import { Link } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { show as showTask } from '@/routes/tasks';

export interface ICreatedTaskListProps {
    tasks: App.Actions.AgentApproval.Data.AgentApprovalTaskData[];
}

/**
 * The tasks an approved proposal made, each a link that opens it.
 */
export function CreatedTaskList({ tasks }: ICreatedTaskListProps) {
    return (
        <ul
            aria-label="Created tasks"
            className="divide-y divide-border px-3.5 py-1.5"
        >
            {tasks.map((task) => (
                <li
                    key={task.public_id}
                    className="flex items-center gap-2 py-1.5 text-sm"
                >
                    <Check
                        className="size-4 shrink-0 text-messages-done"
                        aria-label="Created"
                        role="img"
                    />
                    <Link
                        href={showTask(task.public_id)}
                        className="min-w-0 truncate rounded-sm text-primary underline-offset-2 hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                    >
                        {task.title}
                    </Link>
                </li>
            ))}
        </ul>
    );
}
