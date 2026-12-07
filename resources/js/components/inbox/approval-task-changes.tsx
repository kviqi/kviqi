import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { formatMonthDay } from '@/lib/dates';
import { show as showTask } from '@/routes/tasks';

type TTaskChange = App.Actions.AgentApproval.Data.AgentApprovalTaskChangeData;
type TFieldChange = App.Actions.AgentApproval.Data.ProposedTaskFieldChangeData;

const FIELD_LABELS: Record<App.Enums.TaskChangeField, string> = {
    type: 'Type',
    priority: 'Priority',
    due_date: 'Due',
    assignee: 'Assigned',
    status: 'Status',
};

/**
 * How a value reads: a due date as "Dec 12", and an empty value as nobody
 * assigned, or no date or priority.
 */
function shownValue(change: TFieldChange, value: string | null): string {
    if (value === null) {
        return change.field === 'assignee' ? 'Nobody' : 'None';
    }

    return change.field === 'due_date' ? formatMonthDay(value) : value;
}

export interface IApprovalTaskChangesProps {
    taskChanges: TTaskChange[];
}

/**
 * The changes an `update_tasks` approval would make: each task's title (a
 * link while the task exists), then a line per field, "Due: Dec 12 → Dec 16",
 * with the old value struck through.
 */
export function ApprovalTaskChanges({
    taskChanges,
}: IApprovalTaskChangesProps) {
    return (
        <ul className="space-y-3">
            {taskChanges.map((taskChange, index) => (
                <li
                    key={
                        taskChange.task?.public_id ??
                        `${index}-${taskChange.task_title}`
                    }
                    className="space-y-1"
                >
                    {taskChange.task ? (
                        <Link
                            href={showTask(taskChange.task.public_id)}
                            className="block truncate rounded-sm text-sm font-semibold text-foreground underline-offset-2 hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                        >
                            {taskChange.task.title}
                        </Link>
                    ) : (
                        <p className="truncate text-sm font-semibold text-foreground">
                            {taskChange.task_title}
                        </p>
                    )}
                    <ul className="space-y-0.5">
                        {taskChange.changes.map((change) => (
                            <li
                                key={change.field}
                                className="flex flex-wrap items-center gap-1.5 text-sm"
                            >
                                <span className="text-muted-foreground">
                                    {FIELD_LABELS[change.field]}:
                                </span>
                                <del className="text-muted-foreground">
                                    {shownValue(change, change.from)}
                                </del>
                                <ArrowRight
                                    className="size-3.5 text-muted-foreground"
                                    aria-label="to"
                                    role="img"
                                />
                                <span className="font-medium text-foreground">
                                    {shownValue(change, change.to)}
                                </span>
                            </li>
                        ))}
                    </ul>
                </li>
            ))}
        </ul>
    );
}
