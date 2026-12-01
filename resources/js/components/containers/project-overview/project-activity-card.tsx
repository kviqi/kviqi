import { Link } from '@inertiajs/react';
import { PageCard } from '@/components/page-card';
import { RelativeTime } from '@/components/relative-time';
import { UserAvatar } from '@/components/user-avatar';
import { show as showTask } from '@/routes/tasks';

type TProjectActivity = App.Actions.Container.Data.ProjectActivityData;

interface IProjectActivityCardProps {
    activity: TProjectActivity[];
    /** Where a posted note's line leads: the project's notice board. */
    notesHref: string;
    /** Where an added file's line leads: the project's files. */
    filesHref: string;
}

/** What changed lately: tasks made, moved and commented on, notes posted and files added. */
export function ProjectActivityCard({
    activity,
    notesHref,
    filesHref,
}: IProjectActivityCardProps) {
    return (
        <PageCard title="What changed lately">
            {activity.length === 0 ? (
                <p className="mt-3 text-sm text-muted-foreground">
                    Nothing has happened on this project yet.
                </p>
            ) : (
                <ul className="mt-1.5">
                    {activity.map((item, index) => (
                        <li
                            key={`${item.kind}-${item.subject_public_id}-${item.at}-${index}`}
                            className="flex items-start gap-2.5 border-t border-border py-2.5 text-sm first:border-t-0"
                        >
                            {item.actor ? (
                                <UserAvatar
                                    user={item.actor}
                                    variant="tile"
                                    className="size-6 shrink-0 rounded-md text-[11px]"
                                />
                            ) : (
                                <span
                                    aria-hidden
                                    className="size-6 shrink-0 rounded-md bg-muted"
                                />
                            )}
                            <span className="min-w-0 flex-1 text-muted-foreground">
                                <b className="font-semibold text-foreground">
                                    {item.actor?.name ?? 'Someone'}
                                </b>{' '}
                                {item.on_behalf_of
                                    ? `for ${item.on_behalf_of.name} `
                                    : null}
                                {describe(item)}{' '}
                                <Link
                                    href={subjectHref(
                                        item,
                                        notesHref,
                                        filesHref,
                                    )}
                                    className="font-medium text-foreground hover:underline"
                                >
                                    {item.subject_kind === 'note'
                                        ? `“${item.subject_label}”`
                                        : item.subject_label}
                                </Link>
                            </span>
                            <RelativeTime
                                value={item.at}
                                className="shrink-0 text-[12.5px] text-muted-foreground"
                            />
                        </li>
                    ))}
                </ul>
            )}
        </PageCard>
    );
}

function describe(item: TProjectActivity): string {
    switch (item.kind) {
        case 'created':
            return 'created';
        case 'commented':
            return 'commented on';
        case 'noted':
            return 'posted';
        case 'added_file':
            return 'added';
        default:
            return item.status_type === 'done'
                ? 'finished'
                : `moved to ${item.status_name ?? 'another status'}`;
    }
}

function subjectHref(
    item: TProjectActivity,
    notesHref: string,
    filesHref: string,
): string {
    switch (item.subject_kind) {
        case 'note':
            return notesHref;
        case 'file':
            return filesHref;
        default:
            return showTask.url(item.subject_public_id);
    }
}
