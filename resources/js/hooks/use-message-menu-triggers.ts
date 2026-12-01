import type { KeyboardEvent, MouseEvent } from 'react';
import { useMessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';
import { useLongPress } from '@/hooks/use-long-press';
import type { ILongPressHandlers } from '@/hooks/use-long-press';

/** Right-clicks on these keep the browser's own menu. */
const NATIVE_MENU_TARGETS = 'a, input, textarea';

export interface IMessageMenuTriggers extends ILongPressHandlers {
    onContextMenu(event: MouseEvent<HTMLElement>): void;
    onKeyDown(event: KeyboardEvent<HTMLElement>): void;
}

/**
 * The ways to open a message's menu, to spread on the message: right-click,
 * a long press, and Shift+F10 or the menu key on the focused message. While
 * the message is being edited, only the browser's own menu opens.
 */
export function useMessageMenuTriggers(): IMessageMenuTriggers {
    const { openMenu, isMenuOpen, isEditing } = useMessageActionsContext();
    const longPress = useLongPress((point) => {
        if (!isEditing) {
            openMenu({ ...point, align: 'start', returnFocus: null });
        }
    });

    /** Opens the menu by the message's text, for the keyboard. */
    const openMenuBy = (element: HTMLElement): void => {
        const rect = element.getBoundingClientRect();
        openMenu({
            x: rect.left + 64,
            y: rect.top + 28,
            align: 'start',
            returnFocus: element,
        });
    };

    return {
        ...longPress.handlers,
        onContextMenu: (event) => {
            const target = event.target as HTMLElement;

            // A long press already opened the menu: Android fires this after it.
            if (longPress.claimContextMenu() || isMenuOpen) {
                event.preventDefault();

                return;
            }

            // Menus inside the message are portals; their events still bubble here.
            if (
                isEditing ||
                !event.currentTarget.contains(target) ||
                target.closest(NATIVE_MENU_TARGETS) !== null
            ) {
                return;
            }

            event.preventDefault();

            if (event.clientX === 0 && event.clientY === 0) {
                openMenuBy(event.currentTarget);

                return;
            }

            openMenu({
                x: event.clientX,
                y: event.clientY,
                align: 'start',
                returnFocus: event.currentTarget,
            });
        },
        // Not every browser turns Shift+F10 or the menu key into `contextmenu`.
        onKeyDown: (event) => {
            const isMenuKey =
                event.key === 'ContextMenu' ||
                (event.key === 'F10' && event.shiftKey);

            if (
                !isMenuKey ||
                isEditing ||
                event.target !== event.currentTarget
            ) {
                return;
            }

            event.preventDefault();
            openMenuBy(event.currentTarget);
        },
    };
}
