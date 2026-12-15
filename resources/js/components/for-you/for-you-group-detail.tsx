import { Link } from '@inertiajs/react';
import { Check, GitPullRequest, Undo2 } from 'lucide-react';
import { ForYouAvatar } from '@/components/for-you/for-you-avatar';
import { ForYouDetailBar } from '@/components/for-you/for-you-detail-bar';
import { ForYouDetailIntro } from '@/components/for-you/for-you-detail-intro';
import { ForYouPill } from '@/components/for-you/for-you-pill';
import { Button } from '@/components/ui/button';
import type { IUseForYouActionsReturn } from '@/hooks/use-for-you-actions';
import {
    groupTitle,
    needsActionLabel,
    resultPillOf,
    waitingLineOf,
} from '@/lib/for-you';
import type { TForYouGroup, TForYouView } from '@/lib/for-you';
import { formatRelativeTime } from '@/lib/format-relative-time';
import { open as openActivity } from '@/routes/activity';
import { show as showTask } from '@/routes/tasks';

export interface IForYouGroupDetailProps {
    group: TForYouGroup;
    view: TForYouView;
    actions: IUseForYouActionsReturn;
}

/**
 * An open task row: the newest result an agent posted on it in full, a way to
 * answer an agent that waits, and everything that happened, newest first.
 */
export function ForYouGroupDetail({
    group,
    view,
    actions,
}: IForYouGroupDetailProps) {
    const waiting = waitingLineOf(group);
    const result = group.result;
    const pill = resultPillOf(result);

    return (
        <div className="flex min-h-full flex-col">
            <ForYouDetailBar
                project={group.task?.main_container.name ?? null}
                title={
                    group.lines.length > 1
                        ? `${group.lines.length} updates`
                        : null
                }
                openHref={
                    group.task
                        ? showTask.url(group.task.public_id)
                        : openActivity.url(group.key)
                }
                openLabel={group.task ? 'Open task' : 'Open'}
            />
            <div className="flex flex-col gap-4 px-5 py-5">
                <h2 className="text-[19px] leading-snug font-semibold">
                    {groupTitle(group)}
                </h2>
                <div className="flex flex-wrap gap-2">
                    {waiting ? (
                        <Button asChild>
                            <Link href={openActivity(waiting.id)}>
                                {needsActionLabel(waiting)}
                            </Link>
                        </Button>
                    ) : null}
                    {view === 'done' ? (
                        <Button
                            variant="outline"
                            onClick={() => actions.restoreGroup(group)}
                        >
                            <Undo2 className="size-4" aria-hidden />
                            Back to the inbox
                        </Button>
                    ) : (
                        <Button
                            variant={waiting ? 'outline' : 'default'}
                            onClick={() => actions.markDone(group)}
                        >
                            <Check className="size-4" aria-hidden />
                            Mark done
                        </Button>
                    )}
                    {result?.pull_request_url ? (
                        <Button variant="outline" asChild>
                            <a
                                href={result.pull_request_url}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <GitPullRequest
                                    className="size-4"
                                    aria-hidden
                                />
                                Pull request
                            </a>
                        </Button>
                    ) : null}
                </div>
                {result && !result.is_deleted ? (
                    <ForYouDetailIntro
                        author={{
                            name: result.author_name ?? 'An agent',
                            isAgent: result.author_is_agent,
                        }}
                        at={
                            group.lines.find((line) => line.from_agent)
                                ?.created_at ?? group.updated_at
                        }
                        title="Newest result"
                        body={result.body}
                        aside={
                            pill ? (
                                <ForYouPill pill={pill} className="ml-auto" />
                            ) : null
                        }
                    />
                ) : null}
                <section aria-label="What happened" className="flex flex-col">
                    <h3 className="pb-1 text-xs font-medium text-muted-foreground">
                        What happened
                    </h3>
                    <ol className="flex flex-col">
                        {group.lines.map((line) => (
                            <li
                                key={line.id}
                                className="grid grid-cols-[20px_minmax(0,1fr)] gap-2.5 border-b border-border/60 py-2.5 last:border-b-0"
                            >
                                <ForYouAvatar
                                    name={line.actor_name}
                                    isAgent={line.from_agent}
                                    size="sm"
                                />
                                <div className="flex min-w-0 flex-col gap-0.5">
                                    <div className="flex items-baseline gap-2">
                                        <span className="truncate text-[13px] font-semibold">
                                            {line.title}
                                        </span>
                                        <span className="ml-auto shrink-0 text-xs text-muted-foreground">
                                            {formatRelativeTime(
                                                line.created_at,
                                            )}
                                        </span>
                                    </div>
                                    <p className="text-[13px] leading-relaxed break-words text-muted-foreground">
                                        {line.body}
                                    </p>
                                </div>
                            </li>
                        ))}
                    </ol>
                </section>
            </div>
        </div>
    );
}
