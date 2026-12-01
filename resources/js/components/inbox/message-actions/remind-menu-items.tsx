import { useMessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';
import { RemindPresetMenuItems } from '@/components/remind-preset-menu-items';
import {
    DropdownMenuItem,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';

/**
 * "Remind me later": a few set times, each with the time it goes off, and a
 * way to pick your own. Each makes a todo from the message.
 */
export function RemindMenuItems() {
    const { remindAt, openTodoDialog } = useMessageActionsContext();

    return (
        <>
            <RemindPresetMenuItems onPick={remindAt} />
            <DropdownMenuSeparator />
            <DropdownMenuItem
                onSelect={() => openTodoDialog('custom')}
                className="h-9"
            >
                Pick a date and time…
            </DropdownMenuItem>
        </>
    );
}
