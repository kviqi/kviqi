import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { ApprovalMarkdownBlock } from '@/components/inbox/approval-markdown-block';
import { formatMonthDay } from '@/lib/dates';
import { show as showTask } from '@/routes/tasks';

type TTaskChange = App.Actions.AgentApproval.Data.AgentApprovalTaskChangeData;
type TFieldChange = App.Actions.AgentApproval.Data.ProposedTaskFieldChangeData;

const FIELD_LABELS: Record<App.Enums.TaskChangeField, string> = {
    title: 'Title',
    description: 'Description',
    type: 'Type',
    priority: 'Priority',
    roi: 'ROI',
    due_date: 'Due',
    time_estimate_minutes: 'Estimate',
    sprint_points: 'Points',
    team: 'Team',
    tags: 'Tags',
    assignee: 'Assigned',
    stakeholders: 'Stakeholders',
    status: 'Status',
};

/**
 * How a value reads: a due date as "Dec 12", and an empty value as nobody
 * assigned, or no date, priority, tags, etc.
 */
function shownValue(change: TFieldChange, value: string | null): string {
    if (value === null) {
        return change.field === 'assignee' || change.field === 'stakeholders'
            ? 'Nobody'
            : 'None';
    }

    return change.field === 'due_date' ? formatMonthDay(value) : value;
}

export interface IApprovalTaskChangesProps {
    taskChanges: TTaskChange[];
    /** While pending, proposed descriptions show in full so nothing slips through unseen. */
    isPending?: boolean;
}

/**
 * The changes an `update_tasks` approval would make: each task's title (a
 * link while the task exists), then a line per field, "Due: Dec 12 → Dec 16",
 * with the old value struck through, and full Markdown blocks for descriptions.
 */
export function ApprovalTaskChanges({
    taskChanges,
    isPending = true,
}: IApprovalTaskChangesProps) {
    return (
        <ul className="space-y-3">
            {taskChanges.map((taskChange, index) => (
                <li
                    key={
                        taskChange.task?.public_id ??
                        `${index}-${taskChange.task_title}`
                    }
                    className="space-y-1.5"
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
                    <ul className="space-y-1">
                        {taskChange.changes.map((change) =>
                            change.field === 'description' &&
                            change.to !== null ? (
                                <li key={change.field} className="pt-0.5">
                                    <ApprovalMarkdownBlock
                                        label={
                                            change.from === null
                                                ? 'Description'
                                                : 'Description (replaces current)'
                                        }
                                        value={change.to}
                                        isPending={isPending}
                                        showLabel="Show full description"
                                    />
                                </li>
                            ) : (
                                <li
                                    key={change.field}
                                    className="flex flex-wrap items-center gap-1.5 text-sm"
                                >
                                    <span className="text-muted-foreground">
                                        {FIELD_LABELS[change.field]}:
                                    </span>
                                    <del className="text-muted-foreground">
                                        {change.field === 'description'
                                            ? 'Current description'
                                            : shownValue(change, change.from)}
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
                            ),
                        )}
                    </ul>
                </li>
            ))}
        </ul>
    );
}
