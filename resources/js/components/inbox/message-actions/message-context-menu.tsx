import { ArrowLeft } from 'lucide-react';
import { useState } from 'react';
import { EmojiGridItems } from '@/components/inbox/message-actions/emoji-grid-items';
import { useMessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';
import type { IMessageMenuAnchor } from '@/components/inbox/message-actions/message-actions-context';
import { MessageMenuItems } from '@/components/inbox/message-actions/message-menu-items';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

export interface IMessageContextMenuProps {
    anchor: IMessageMenuAnchor;
    onClose(): void;
}

/**
 * The menu a right-click, a long press or the "More" button opens, at that
 * spot. Its "+" swaps the menu for the full emoji grid.
 */
export function MessageContextMenu({
    anchor,
    onClose,
}: IMessageContextMenuProps) {
    const { message, react } = useMessageActionsContext();
    const [view, setView] = useState<'menu' | 'emoji'>('menu');

    return (
        <DropdownMenu open onOpenChange={(open) => !open && onClose()}>
            <DropdownMenuTrigger asChild>
                {/* An invisible point to open from; its spot changes with every opening. */}
                <span
                    aria-hidden
                    className="pointer-events-none fixed size-px"
                    style={{ left: anchor.x, top: anchor.y }}
                />
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align={anchor.align}
                collisionPadding={8}
                aria-label={`Actions for the message from ${message.author.name}`}
                onCloseAutoFocus={(event) => {
                    event.preventDefault();

                    // Leave focus where an action put it, such as the edit box or a dialog.
                    if (document.activeElement === document.body) {
                        anchor.returnFocus?.focus();
                    }
                }}
                className="w-72 rounded-xl p-1.5 shadow-lg"
            >
                {view === 'menu' ? (
                    <MessageMenuItems onShowAllEmoji={() => setView('emoji')} />
                ) : (
                    <>
                        <DropdownMenuItem
                            onSelect={(event) => {
                                event.preventDefault();
                                setView('menu');
                            }}
                            className="h-9 gap-2.5 text-sm"
                        >
                            <ArrowLeft aria-hidden />
                            Back
                        </DropdownMenuItem>
                        <EmojiGridItems onPick={react} />
                    </>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
