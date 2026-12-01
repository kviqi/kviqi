import { router } from '@inertiajs/react';
import { LogOut } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { Button } from '@/components/ui/button';
import {
    conversationHeading,
    conversationNoun,
} from '@/lib/conversation-helpers';
import type { TConversationData } from '@/lib/conversation-helpers';
import { destroy as destroyConversation } from '@/routes/inbox';

export interface ILeaveChatButtonProps {
    conversation: TConversationData;
}

/** What leaving does: it deletes the place when you are its last person. */
function leaveDescription(conversation: TConversationData): ReactNode {
    const name = (
        <span className="font-medium text-foreground">
            {conversationHeading(conversation)}
        </span>
    );

    if (conversation.people_count <= 1) {
        return (
            <>
                {name} will be deleted with all its messages, since you are the
                only person in it. This cannot be undone.
            </>
        );
    }

    return (
        <>
            You stop seeing {name} and its messages, and your agents leave with
            you.{' '}
            {conversation.kind === 'channel' &&
            conversation.visibility === 'public'
                ? 'You can join it again from Browse channels.'
                : 'Someone in it can add you back.'}
        </>
    );
}

/**
 * Leaves a chat or channel, after asking. As its last person, leaving
 * deletes it.
 */
export function LeaveChatButton({ conversation }: ILeaveChatButtonProps) {
    const [isConfirming, setIsConfirming] = useState(false);
    const [isLeaving, setIsLeaving] = useState(false);
    const noun = conversationNoun(conversation);

    const leave = (): void => {
        router.delete(destroyConversation.url(conversation.public_id), {
            onStart: () => setIsLeaving(true),
            onSuccess: () => toast.success(`You left the ${noun}`),
            onError: () => toast.error(`Could not leave the ${noun}`),
            onFinish: () => {
                setIsLeaving(false);
                setIsConfirming(false);
            },
        });
    };

    return (
        <>
            <Button
                type="button"
                variant="outline"
                onClick={() => setIsConfirming(true)}
                className="min-h-11 w-full rounded-lg text-destructive hover:text-destructive md:min-h-9"
            >
                <LogOut aria-hidden />
                Leave {noun}
            </Button>
            <ConfirmDestructiveDialog
                open={isConfirming}
                title={`Leave this ${noun}?`}
                description={leaveDescription(conversation)}
                confirmLabel={`Leave ${noun}`}
                isProcessing={isLeaving}
                onOpenChange={setIsConfirming}
                onConfirm={leave}
            />
        </>
    );
}
