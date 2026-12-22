import { Link } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { show as showTask } from '@/routes/tasks';

export type TIssueTriggerEventData =
    App.Actions.GitHubIssueTrigger.Data.GitHubIssueTriggerEventData;

type TOutcome = App.Enums.GitHubIssueTriggerOutcome;

export interface IIssueTriggerEventsListProps {
    events: TIssueTriggerEventData[];
}

const OUTCOME_LABELS: Record<
    TOutcome,
    { label: string; variant: 'default' | 'secondary' | 'outline' }
> = {
    started: { label: 'Started', variant: 'default' },
    skipped_duplicate: { label: 'Duplicate', variant: 'secondary' },
    skipped_rate_limited: { label: 'Rate limited', variant: 'outline' },
    skipped_disabled: { label: 'Paused', variant: 'outline' },
    skipped_agent_unavailable: {
        label: 'Agent unavailable',
        variant: 'outline',
    },
    skipped_container_unavailable: {
        label: 'Project unavailable',
        variant: 'outline',
    },
};

export function IssueTriggerEventsList({
    events,
}: IIssueTriggerEventsListProps) {
    if (events.length === 0) {
        return (
            <p className="text-xs text-muted-foreground">
                No webhook deliveries recorded yet.
            </p>
        );
    }

    return (
        <ul className="divide-y divide-border rounded-md border border-border">
            {events.map((event) => {
                const badge = OUTCOME_LABELS[event.outcome];

                return (
                    <li
                        key={event.id}
                        className="flex flex-col gap-1.5 p-3 text-xs sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div className="min-w-0 space-y-1">
                            <div className="flex flex-wrap items-center gap-2">
                                <Badge variant={badge.variant}>
                                    {badge.label}
                                </Badge>
                                <a
                                    href={event.github_issue_url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="truncate font-medium text-foreground underline-offset-4 hover:underline"
                                >
                                    {event.repository_name}#
                                    {event.github_issue_number}{' '}
                                    {event.github_issue_title}
                                </a>
                            </div>
                            <p className="text-muted-foreground">
                                Label{' '}
                                <span className="font-medium text-foreground">
                                    {event.label}
                                </span>
                                {event.reason ? ` · ${event.reason}` : null}
                            </p>
                        </div>
                        <div className="flex shrink-0 items-center gap-3 text-muted-foreground">
                            {event.task_public_id ? (
                                <Link
                                    href={showTask(event.task_public_id)}
                                    className="font-medium text-foreground underline-offset-4 hover:underline"
                                >
                                    Open task
                                </Link>
                            ) : null}
                            <span>
                                {new Date(event.created_at).toLocaleString()}
                            </span>
                        </div>
                    </li>
                );
            })}
        </ul>
    );
}
