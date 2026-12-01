import { Hash, MessageCircle, SquarePen, User } from 'lucide-react';
import type { TMessagesDialog } from '@/components/inbox/messages-dialogs';
import { SIDEBAR_PANEL_ACTION_CLASS } from '@/components/sidebar/sidebar-panel-action';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

export interface IMessagesNewMenuProps {
    onOpen(dialog: TMessagesDialog): void;
}

/** The "New" button in Chat: a new channel, group chat or message. */
export function MessagesNewMenu({ onOpen }: IMessagesNewMenuProps) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    aria-label="New"
                    title="New channel, group chat or message"
                    className={SIDEBAR_PANEL_ACTION_CLASS}
                >
                    <SquarePen
                        className="size-[18px]"
                        strokeWidth={2}
                        aria-hidden
                    />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" side="bottom" className="w-52">
                <DropdownMenuItem onSelect={() => onOpen('channel')}>
                    <Hash />
                    New channel
                </DropdownMenuItem>
                <DropdownMenuItem onSelect={() => onOpen('chat')}>
                    <MessageCircle />
                    New group chat
                </DropdownMenuItem>
                <DropdownMenuItem onSelect={() => onOpen('direct')}>
                    <User />
                    New message
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
