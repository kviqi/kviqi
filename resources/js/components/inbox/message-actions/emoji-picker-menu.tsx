import type { ReactNode } from 'react';
import { EmojiGridItems } from '@/components/inbox/message-actions/emoji-grid-items';
import { useMessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

export interface IEmojiPickerMenuProps {
    /** The button that opens it. */
    children: ReactNode;
    open?: boolean;
    onOpenChange?(open: boolean): void;
    align?: 'start' | 'end';
}

/**
 * Every emoji to react to the message with, opened from a button.
 */
export function EmojiPickerMenu({
    children,
    open,
    onOpenChange,
    align = 'start',
}: IEmojiPickerMenuProps) {
    const { react } = useMessageActionsContext();

    return (
        <DropdownMenu open={open} onOpenChange={onOpenChange}>
            <DropdownMenuTrigger asChild>{children}</DropdownMenuTrigger>
            <DropdownMenuContent
                align={align}
                aria-label="Pick an emoji"
                className="w-80 rounded-xl p-1.5 shadow-lg"
            >
                <EmojiGridItems onPick={react} />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
