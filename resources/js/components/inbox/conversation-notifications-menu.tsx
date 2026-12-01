import { router } from '@inertiajs/react';
import { AtSign, Bell, BellOff } from 'lucide-react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { TConversationData } from '@/lib/conversation-helpers';
import { update as updateNotifications } from '@/routes/inbox/notifications';

export interface IConversationNotificationsMenuProps {
    conversation: TConversationData;
}

const ICONS = { all: Bell, mentions: AtSign, muted: BellOff } as const;

/**
 * Which new messages in the conversation pop up for you: all of them, only
 * ones that tag you, or none. A direct conversation has no tags, so it
 * offers only on or muted.
 */
export function ConversationNotificationsMenu({
    conversation,
}: IConversationNotificationsMenuProps) {
    const Icon = ICONS[conversation.notifications];

    const change = (notifications: string): void => {
        router.patch(
            updateNotifications.url(conversation.public_id),
            { notifications },
            {
                preserveScroll: true,
                only: ['conversation', 'conversations'],
                onError: () => toast.error('The setting was not saved'),
            },
        );
    };

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    className="size-11 md:size-9"
                    aria-label="Notifications"
                >
                    <Icon />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-56">
                <DropdownMenuLabel>Pop up new messages</DropdownMenuLabel>
                <DropdownMenuRadioGroup
                    value={conversation.notifications}
                    onValueChange={change}
                >
                    <DropdownMenuRadioItem value="all">
                        All messages
                    </DropdownMenuRadioItem>
                    {conversation.kind === 'direct' ? null : (
                        <DropdownMenuRadioItem value="mentions">
                            Only when I'm tagged
                        </DropdownMenuRadioItem>
                    )}
                    <DropdownMenuRadioItem value="muted">
                        Muted
                    </DropdownMenuRadioItem>
                </DropdownMenuRadioGroup>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
