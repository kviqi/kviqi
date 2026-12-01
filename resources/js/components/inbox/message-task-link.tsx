import { Link } from '@inertiajs/react';
import { ListChecks } from 'lucide-react';
import { show as showTask } from '@/routes/tasks';

export interface IMessageTaskLinkProps {
    task: { public_id: string; title: string };
    label?: string;
}

/**
 * Opens the task a message or approval is about.
 */
export function MessageTaskLink({
    task,
    label = 'About',
}: IMessageTaskLinkProps) {
    return (
        <Link
            href={showTask(task.public_id)}
            className="inline-flex max-w-full items-center gap-1.5 rounded-md text-xs font-medium text-primary underline-offset-2 hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
        >
            <ListChecks className="size-3.5 shrink-0" aria-hidden />
            <span className="truncate">
                {label}: {task.title}
            </span>
        </Link>
    );
}
