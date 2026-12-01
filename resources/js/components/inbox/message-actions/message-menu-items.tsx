import {
    AlarmClock,
    Copy,
    Link2,
    ListTodo,
    Pencil,
    Plus,
    SquarePlus,
    Trash2,
} from 'lucide-react';
import { useMessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';
import { QuickReactionItems } from '@/components/inbox/message-actions/quick-reaction-items';
import { RemindMenuItems } from '@/components/inbox/message-actions/remind-menu-items';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
} from '@/components/ui/dropdown-menu';

export interface IMessageMenuItemsProps {
    onShowAllEmoji(): void;
}

const ITEM_CLASS = 'h-9 gap-2.5 rounded-md px-2.5 text-sm';

/**
 * The message menu: quick reactions, then edit, copy, remind, todo, make a
 * task and delete. Edit and delete show on your own messages only.
 */
export function MessageMenuItems({ onShowAllEmoji }: IMessageMenuItemsProps) {
    const {
        message,
        startEdit,
        copyText,
        copyLink,
        openTodoDialog,
        openTaskDialog,
        askDelete,
    } = useMessageActionsContext();

    return (
        <>
            <DropdownMenuGroup
                aria-label="Quick reactions"
                className="flex justify-between gap-1 px-1 pt-1 pb-2"
            >
                <QuickReactionItems
                    inMenu
                    limit={5}
                    className="size-9 justify-center bg-muted p-0 text-lg leading-none"
                />
                <DropdownMenuItem
                    aria-label="More emoji"
                    textValue="More emoji"
                    onSelect={(event) => {
                        event.preventDefault();
                        onShowAllEmoji();
                    }}
                    className="size-9 justify-center bg-muted p-0"
                >
                    <Plus aria-hidden />
                </DropdownMenuItem>
            </DropdownMenuGroup>
            <DropdownMenuSeparator />
            {message.can_edit ? (
                <DropdownMenuItem onSelect={startEdit} className={ITEM_CLASS}>
                    <Pencil aria-hidden />
                    Edit message
                </DropdownMenuItem>
            ) : null}
            <DropdownMenuItem onSelect={copyText} className={ITEM_CLASS}>
                <Copy aria-hidden />
                Copy text
            </DropdownMenuItem>
            <DropdownMenuItem onSelect={copyLink} className={ITEM_CLASS}>
                <Link2 aria-hidden />
                Copy link
            </DropdownMenuItem>
            <DropdownMenuSeparator />
            <DropdownMenuSub>
                <DropdownMenuSubTrigger className={ITEM_CLASS}>
                    <AlarmClock aria-hidden />
                    Remind me later
                </DropdownMenuSubTrigger>
                <DropdownMenuSubContent className="w-56 rounded-xl p-1.5 shadow-lg">
                    <RemindMenuItems />
                </DropdownMenuSubContent>
            </DropdownMenuSub>
            <DropdownMenuItem
                onSelect={() => openTodoDialog('tomorrow')}
                className={ITEM_CLASS}
            >
                <ListTodo aria-hidden />
                Add to todos with a note…
            </DropdownMenuItem>
            <DropdownMenuItem onSelect={openTaskDialog} className={ITEM_CLASS}>
                <SquarePlus aria-hidden />
                Make a task…
            </DropdownMenuItem>
            {message.can_edit ? (
                <>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        variant="destructive"
                        onSelect={askDelete}
                        className={ITEM_CLASS}
                    >
                        <Trash2 aria-hidden />
                        Delete message
                    </DropdownMenuItem>
                </>
            ) : null}
        </>
    );
}
