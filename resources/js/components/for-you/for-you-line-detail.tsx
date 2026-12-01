import { Link } from '@inertiajs/react';
import { ForYouDetailBar } from '@/components/for-you/for-you-detail-bar';
import { ForYouDetailIntro } from '@/components/for-you/for-you-detail-intro';
import { Button } from '@/components/ui/button';
import { useClearLine } from '@/hooks/use-clear-line';
import { needsActionLabel, waitsOnYou } from '@/lib/for-you';
import type { TActivityData } from '@/lib/for-you';
import { open as openActivity } from '@/routes/activity';

export interface IForYouLineDetailProps {
    line: TActivityData;
    /** Opens the todo editor for the line's task. */
    onAddTodo(taskPublicId: string): void;
}

/**
 * An open update or question: who, what and when, the way to it, and making a
 * todo of it when there is something to do.
 */
export function ForYouLineDetail({ line, onAddTodo }: IForYouLineDetailProps) {
    const toggleCleared = useClearLine(line);
    const taskPublicId = line.task_public_id;

    return (
        <div className="flex min-h-full flex-col">
            <ForYouDetailBar
                project={null}
                title={null}
                openHref={openActivity.url(line.id)}
                openLabel="Open"
            />
            <div className="flex flex-col gap-4 px-5 py-5">
                <ForYouDetailIntro
                    author={{
                        name: line.actor_name ?? 'kviqi',
                        isAgent: line.from_agent,
                    }}
                    at={line.created_at}
                    title={line.title}
                    body={line.body}
                />
                <div className="flex flex-wrap gap-2">
                    {waitsOnYou(line) ? (
                        <Button asChild>
                            <Link href={openActivity(line.id)}>
                                {needsActionLabel(line)}
                            </Link>
                        </Button>
                    ) : null}
                    {taskPublicId ? (
                        <Button
                            variant="outline"
                            onClick={() => onAddTodo(taskPublicId)}
                        >
                            Add to my todos
                        </Button>
                    ) : null}
                    <Button variant="outline" onClick={toggleCleared}>
                        {line.is_archived ? 'Restore' : 'Clear'}
                    </Button>
                </div>
            </div>
        </div>
    );
}
