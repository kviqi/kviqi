import { AlarmClock, Ellipsis, SmilePlus, SquarePlus } from 'lucide-react';
import { useState } from 'react';
import { EmojiPickerMenu } from '@/components/inbox/message-actions/emoji-picker-menu';
import { useMessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';
import { QuickReactionItems } from '@/components/inbox/message-actions/quick-reaction-items';
import { RemindMenuItems } from '@/components/inbox/message-actions/remind-menu-items';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

const BUTTON_CLASS =
    'flex size-9 shrink-0 items-center justify-center rounded-lg text-muted-foreground transition hover:bg-muted hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none data-[state=open]:bg-muted';

/**
 * The bar that appears over a message on hover or focus: six quick
 * reactions, more emoji, "Make a task", "Remind me later" and the full menu. It stays while
 * one of its menus is open. Its buttons are for the mouse and stay out of the
 * tab order: the keyboard reaches the same actions through the message menu.
 */
export function MessageHoverToolbar() {
    const { openMenu, isMenuOpen, openTaskDialog } = useMessageActionsContext();
    const [openMenuName, setOpenMenuName] = useState<'emoji' | 'remind' | null>(
        null,
    );

    const toggle = (name: 'emoji' | 'remind') => (open: boolean) =>
        setOpenMenuName(open ? name : null);

    return (
        <div
            role="toolbar"
            aria-label="Message actions"
            className={cn(
                'absolute -top-6 right-4 z-10 flex items-center gap-0.5 rounded-xl border border-border bg-popover p-1 text-popover-foreground shadow-md pointer-coarse:hidden',
                openMenuName === null && !isMenuOpen
                    ? 'invisible group-focus-within:visible group-hover:visible'
                    : 'visible',
            )}
        >
            <QuickReactionItems
                className={cn(
                    BUTTON_CLASS,
                    'text-xl leading-none hover:scale-110',
                )}
            />
            <span aria-hidden className="mx-1 h-6 w-px bg-border" />
            <EmojiPickerMenu
                open={openMenuName === 'emoji'}
                onOpenChange={toggle('emoji')}
                align="end"
            >
                <button
                    type="button"
                    tabIndex={-1}
                    aria-label="More emoji"
                    title="More emoji"
                    className={BUTTON_CLASS}
                >
                    <SmilePlus className="size-5" aria-hidden />
                </button>
            </EmojiPickerMenu>
            <button
                type="button"
                tabIndex={-1}
                aria-label="Make a task"
                title="Make a task"
                className={BUTTON_CLASS}
                onClick={openTaskDialog}
            >
                <SquarePlus className="size-[18px]" aria-hidden />
            </button>
            <DropdownMenu
                open={openMenuName === 'remind'}
                onOpenChange={toggle('remind')}
            >
                <DropdownMenuTrigger asChild>
                    <button
                        type="button"
                        tabIndex={-1}
                        aria-label="Remind me later"
                        title="Remind me later"
                        className={BUTTON_CLASS}
                    >
                        <AlarmClock className="size-[18px]" aria-hidden />
                    </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    align="end"
                    className="w-56 rounded-xl p-1.5 shadow-lg"
                >
                    <RemindMenuItems />
                </DropdownMenuContent>
            </DropdownMenu>
            <button
                type="button"
                tabIndex={-1}
                aria-label="More actions"
                title="More actions"
                className={BUTTON_CLASS}
                onClick={(event) => {
                    const button = event.currentTarget;
                    const rect = button.getBoundingClientRect();
                    openMenu({
                        x: rect.right,
                        y: rect.bottom + 4,
                        align: 'end',
                        returnFocus: button,
                    });
                }}
            >
                <Ellipsis className="size-[18px]" aria-hidden />
            </button>
        </div>
    );
}
