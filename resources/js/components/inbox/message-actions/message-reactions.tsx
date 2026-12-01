import { SmilePlus } from 'lucide-react';
import { EmojiPickerMenu } from '@/components/inbox/message-actions/emoji-picker-menu';
import { useMessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';
import { ReactionPill } from '@/components/inbox/message-actions/reaction-pill';

/**
 * The reaction pills under a message, and a dashed pill to add one. Nothing
 * shows while a message has no reactions.
 */
export function MessageReactions() {
    const { message } = useMessageActionsContext();

    if (message.reactions.length === 0) {
        return null;
    }

    return (
        <div className="flex flex-wrap gap-1.5 pt-1.5">
            {message.reactions.map((reaction) => (
                <ReactionPill key={reaction.emoji} reaction={reaction} />
            ))}
            <EmojiPickerMenu>
                <button
                    type="button"
                    aria-label="Add a reaction"
                    title="Add a reaction"
                    className="flex h-7 w-9 items-center justify-center rounded-full border border-dashed border-muted-foreground/40 text-muted-foreground transition-colors hover:border-muted-foreground hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none data-[state=open]:border-muted-foreground"
                >
                    <SmilePlus className="size-4" aria-hidden />
                </button>
            </EmojiPickerMenu>
        </div>
    );
}
