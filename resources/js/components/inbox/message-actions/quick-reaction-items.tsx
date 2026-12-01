import { useMessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';
import { useMessageListContext } from '@/components/inbox/message-actions/message-list-context';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { emojiLabel } from '@/lib/emoji-catalog';

export interface IQuickReactionItemsProps {
    /** How many of your quick reactions to show; all of them by default. */
    limit?: number;
    /** Menu items in the message menu, rather than the hover bar's buttons. */
    inMenu?: boolean;
    className?: string;
}

/**
 * Your quick reactions, most used first, as buttons that react to the
 * message: in the hover bar, or as items in the message menu. Hover bar
 * buttons stay out of the tab order; the keyboard reaches them in the menu.
 */
export function QuickReactionItems({
    limit,
    inMenu = false,
    className,
}: IQuickReactionItemsProps) {
    const { quickReactions } = useMessageListContext();
    const { react } = useMessageActionsContext();

    return quickReactions.slice(0, limit).map((emoji) => {
        const label = emojiLabel(emoji);
        const content = <span aria-hidden>{emoji}</span>;

        return inMenu ? (
            <DropdownMenuItem
                key={emoji}
                textValue={label}
                aria-label={`React with ${label}`}
                onSelect={() => react(emoji)}
                className={className}
            >
                {content}
            </DropdownMenuItem>
        ) : (
            <button
                key={emoji}
                type="button"
                tabIndex={-1}
                aria-label={`React with ${label}`}
                title={label}
                onClick={() => react(emoji)}
                className={className}
            >
                {content}
            </button>
        );
    });
}
