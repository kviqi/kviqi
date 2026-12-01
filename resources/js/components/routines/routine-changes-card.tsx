import { Link } from '@inertiajs/react';
import { PageCard } from '@/components/page-card';
import { RelativeTime } from '@/components/relative-time';
import { routineChangeText, runAnswerHref } from '@/lib/routines';

type TRoutineChangeData = App.Actions.Routine.Data.RoutineChangeData;

export interface IRoutineChangesCardProps {
    changes: TRoutineChangeData[];
}

/** "Changes": who made, changed, paused or resumed it, and which agent proposed it, newest first. */
export function RoutineChangesCard({ changes }: IRoutineChangesCardProps) {
    return (
        <PageCard title="Changes">
            {changes.length === 0 ? (
                <p className="mt-2 text-sm text-muted-foreground">
                    No changes yet.
                </p>
            ) : (
                <ol className="mt-2 grid gap-2.5" aria-label="Changes">
                    {changes.map((change) => (
                        <li
                            key={`${change.change}-${change.at}`}
                            className="text-[13.5px]"
                        >
                            <span className="font-medium">
                                {change.by_name ?? 'kviqi'}
                            </span>{' '}
                            {routineChangeText(change)}
                            <RelativeTime
                                value={change.at}
                                className="ml-1.5"
                            />
                            {change.proposed_by ? (
                                <ProposedBy creator={change.proposed_by} />
                            ) : null}
                        </li>
                    ))}
                </ol>
            )}
        </PageCard>
    );
}

interface IProposedByProps {
    creator: App.Actions.Routine.Data.RoutineCreatorData;
}

/** "Proposed by <agent>" on its own line, the agent linking to the chat or task where it did. */
function ProposedBy({ creator }: IProposedByProps) {
    const href = runAnswerHref(
        creator.conversation_public_id,
        creator.task_public_id,
    );

    return (
        <span className="block text-muted-foreground">
            Proposed by{' '}
            {href ? (
                <Link
                    href={href}
                    className="rounded-sm font-medium text-foreground hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    {creator.agent_name}
                </Link>
            ) : (
                creator.agent_name
            )}
        </span>
    );
}
