import { usePage } from '@inertiajs/react';
import { AddMembersButton } from '@/components/inbox/add-members-button';
import { ConversationMemberRow } from '@/components/inbox/conversation-member-row';
import { DetailsSectionHeading } from '@/components/inbox/details-section-heading';
import { RemoveMemberButton } from '@/components/inbox/remove-member-button';
import { groupAgentDescription } from '@/lib/conversation-helpers';
import type {
    TConversationData,
    TParticipantData,
} from '@/lib/conversation-helpers';

export interface IConversationMembersSectionProps {
    conversation: TConversationData;
}

const CREATED_IT = (
    <span className="shrink-0 text-xs text-muted-foreground">Created it</span>
);

/**
 * Everyone in a chat or channel: you, the other people, then the agents with
 * whose they are and when they answer. The creator and stack admins can
 * remove anyone; you can remove your own agents.
 */
export function ConversationMembersSection({
    conversation,
}: IConversationMembersSectionProps) {
    const { auth } = usePage().props;
    const people = conversation.participants.filter(
        (member) => !member.is_agent,
    );
    const agents = conversation.participants.filter(
        (member) => member.is_agent,
    );
    const canRemove = (member: TParticipantData): boolean =>
        conversation.can_manage || member.is_viewers_agent;
    const trailingFor = (member: TParticipantData) =>
        member.is_creator ? (
            CREATED_IT
        ) : canRemove(member) ? (
            <RemoveMemberButton conversation={conversation} member={member} />
        ) : null;

    return (
        <section className="space-y-1">
            <DetailsSectionHeading
                title={`Members · ${conversation.participants.length + 1}`}
                action={
                    <AddMembersButton
                        conversation={conversation}
                        variant="section"
                    />
                }
            />
            <ul>
                <ConversationMemberRow
                    member={{ name: auth.user.name }}
                    avatarUrl={auth.user.avatar}
                    isYou
                    trailing={
                        conversation.viewer_is_creator ? CREATED_IT : null
                    }
                />
                {[...people, ...agents].map((member) => (
                    <ConversationMemberRow
                        key={member.email}
                        member={member}
                        description={
                            member.is_agent
                                ? groupAgentDescription(
                                      member,
                                      conversation.agents_start_on_tag,
                                  )
                                : undefined
                        }
                        trailing={trailingFor(member)}
                    />
                ))}
            </ul>
        </section>
    );
}
