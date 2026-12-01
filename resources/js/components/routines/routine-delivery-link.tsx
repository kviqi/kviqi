import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { routineDeliveryText } from '@/lib/routines';
import { cn } from '@/lib/utils';
import { index as inboxIndex, show as showConversation } from '@/routes/inbox';
import { show as showTask } from '@/routes/tasks';

type TRoutineData = App.Actions.Routine.Data.RoutineData;

/**
 * Where a routine's answers go, when the viewer can open it: the chat, the
 * task, or the owner's conversation with the agent (the inbox until there is
 * one). Null when it names something they can't see.
 */
function routineDeliveryHref(
    routine: TRoutineData,
): NonNullable<InertiaLinkProps['href']> | null {
    const { delivery } = routine;

    if (delivery.kind === 'inbox') {
        if (routine.inbox_conversation_public_id) {
            return showConversation(routine.inbox_conversation_public_id);
        }

        return routine.is_own ? inboxIndex() : null;
    }

    if (routine.delivery_target_name === null) {
        return null;
    }

    if (delivery.kind === 'channel' && delivery.conversation) {
        return showConversation(delivery.conversation);
    }

    return delivery.kind === 'task' && delivery.task
        ? showTask(delivery.task)
        : null;
}

export interface IRoutineDeliveryLinkProps {
    routine: TRoutineData;
    className?: string;
}

/** Where a routine's answers go, as a link when the viewer can open it. */
export function RoutineDeliveryLink({
    routine,
    className,
}: IRoutineDeliveryLinkProps) {
    const href = routineDeliveryHref(routine);
    const text = routineDeliveryText(routine);

    if (href === null) {
        return <span className={className}>{text}</span>;
    }

    return (
        <Link
            href={href}
            className={cn(
                'rounded-sm font-medium hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                className,
            )}
        >
            {text}
        </Link>
    );
}
