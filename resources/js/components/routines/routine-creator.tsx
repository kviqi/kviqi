import { Link } from '@inertiajs/react';
import { runAnswerHref } from '@/lib/routines';

export interface IRoutineCreatorProps {
    creator: App.Actions.Routine.Data.RoutineCreatorData;
}

/** "Proposed by <agent>", with a link to the chat or task where it did. */
export function RoutineCreator({ creator }: IRoutineCreatorProps) {
    const href = runAnswerHref(
        creator.conversation_public_id,
        creator.task_public_id,
    );

    return (
        <>
            {creator.agent_name}
            {href ? (
                <>
                    ,{' '}
                    <Link
                        href={href}
                        className="rounded-sm font-medium hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        {creator.conversation_public_id
                            ? 'in the chat'
                            : 'on the task'}
                    </Link>
                </>
            ) : null}
        </>
    );
}
