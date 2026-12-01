import { UserAvatar } from '@/components/user-avatar';
import {
    participantNames,
    pileParticipants,
    PILE_SIZE,
} from '@/lib/chat-agents';
import type { TConversationData } from '@/lib/conversation-helpers';
import { cn } from '@/lib/utils';

export interface IParticipantPileProps {
    conversation: TConversationData;
    /** The ring between faces takes the row's own background. */
    isActive: boolean;
}

/**
 * Who is in a chat or channel, at the end of its sidebar row: agents as
 * rounded squares with their emoji, people as circles with initials, agents
 * first, up to three and then "+N". A channel shows only its agents.
 * Hovering names everyone.
 */
export function ParticipantPile({
    conversation,
    isActive,
}: IParticipantPileProps) {
    const participants = pileParticipants(conversation);

    if (participants.length === 0) {
        return null;
    }

    const shown = participants.slice(0, PILE_SIZE);
    const hiddenCount = participants.length - shown.length;
    const names = participantNames(participants);

    return (
        <span
            className="flex shrink-0 items-center"
            title={names}
            aria-label={`With ${names}`}
            role="img"
        >
            {shown.map((participant, index) => (
                <UserAvatar
                    key={participant.email}
                    user={participant}
                    variant="tile"
                    className={cn(
                        'size-[18px] text-[8px] ring-2',
                        participant.is_agent ? 'rounded-[4px]' : 'rounded-full',
                        isActive ? 'ring-sidebar-primary' : 'ring-sidebar',
                        index > 0 && '-ml-1',
                    )}
                />
            ))}
            {hiddenCount > 0 ? (
                <span className="ml-1 text-[11px] text-sidebar-muted">
                    +{hiddenCount}
                </span>
            ) : null}
        </span>
    );
}
