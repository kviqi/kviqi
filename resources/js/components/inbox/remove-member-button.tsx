import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { Button } from '@/components/ui/button';
import {
    CONVERSATION_CHANGE_PROPS,
    conversationHeading,
} from '@/lib/conversation-helpers';
import type {
    TConversationData,
    TParticipantData,
} from '@/lib/conversation-helpers';
import { destroy as destroyAgent } from '@/routes/inbox/agents';
import { destroy as destroyMember } from '@/routes/inbox/members';

export interface IRemoveMemberButtonProps {
    conversation: TConversationData;
    member: TParticipantData;
}

const MEMBER_ACTION_CLASS =
    'h-7 shrink-0 rounded-md px-2 text-xs reveal-on-hover max-sm:h-9';

/**
 * Removes a person (after asking, as their agents leave with them) or an
 * agent (straight away, since it can be added back).
 */
export function RemoveMemberButton({
    conversation,
    member,
}: IRemoveMemberButtonProps) {
    const [isConfirming, setIsConfirming] = useState(false);
    const [isRemoving, setIsRemoving] = useState(false);
    const place = conversationHeading(conversation);

    const remove = (): void => {
        const options = {
            only: CONVERSATION_CHANGE_PROPS,
            preserveScroll: true,
            onStart: () => setIsRemoving(true),
            onSuccess: () => {
                toast.success(`${member.name} was removed`);
                setIsConfirming(false);
            },
            onError: () => toast.error(`Could not remove ${member.name}`),
            onFinish: () => setIsRemoving(false),
        };

        if (member.is_agent && member.agent_public_id) {
            router.delete(
                destroyAgent.url([
                    conversation.public_id,
                    member.agent_public_id,
                ]),
                options,
            );
        } else {
            router.delete(destroyMember.url(conversation.public_id), {
                ...options,
                data: { email: member.email },
            });
        }
    };

    return (
        <>
            <Button
                type="button"
                variant="outline"
                size="sm"
                onClick={member.is_agent ? remove : () => setIsConfirming(true)}
                disabled={isRemoving}
                aria-label={`Remove ${member.name}`}
                className={MEMBER_ACTION_CLASS}
            >
                Remove
            </Button>
            {member.is_agent ? null : (
                <ConfirmDestructiveDialog
                    open={isConfirming}
                    title={`Remove ${member.name}?`}
                    description={
                        <>
                            They lose access to{' '}
                            <span className="font-medium text-foreground">
                                {place}
                            </span>{' '}
                            and its messages, and their agents leave with them.
                            Anyone in it can add them back.
                        </>
                    }
                    confirmLabel="Remove person"
                    isProcessing={isRemoving}
                    onOpenChange={setIsConfirming}
                    onConfirm={remove}
                />
            )}
        </>
    );
}
