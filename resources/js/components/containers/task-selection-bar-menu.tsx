import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { TaskSelectionBarButton } from '@/components/containers/task-selection-bar-button';
import {
    TaskSelectionPhoneTile,
    TaskSelectionSheetRow,
} from '@/components/containers/task-selection-phone-buttons';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

/** Where the menu's button sits: the bar, the phone bar, or the phone's sheet. */
export type TTaskSelectionMenuVariant = 'bar' | 'tile' | 'row';

/** What every selection menu takes to place its button. */
export interface ITaskSelectionMenuPlacement {
    variant?: TTaskSelectionMenuVariant;
    /** Replaces the button's own label, such as "Due date" in the sheet. */
    label?: string;
}

export interface ITaskSelectionBarMenuProps {
    icon: LucideIcon;
    label: string;
    variant?: TTaskSelectionMenuVariant;
    iconOnly?: boolean;
    /** Width and any other look of the menu. */
    contentClassName?: string;
    children: ReactNode;
}

/** A selection-bar button with its menu, which opens upwards. */
export function TaskSelectionBarMenu({
    icon,
    label,
    variant = 'bar',
    iconOnly = false,
    contentClassName,
    children,
}: ITaskSelectionBarMenuProps) {
    return (
        <DropdownMenu modal={false}>
            <DropdownMenuTrigger asChild>
                {variant === 'bar' ? (
                    <TaskSelectionBarButton
                        icon={icon}
                        label={label}
                        iconOnly={iconOnly}
                    />
                ) : variant === 'tile' ? (
                    <TaskSelectionPhoneTile icon={icon} label={label} />
                ) : (
                    <TaskSelectionSheetRow icon={icon} label={label} />
                )}
            </DropdownMenuTrigger>
            <DropdownMenuContent
                side="top"
                align="start"
                sideOffset={10}
                collisionPadding={12}
                className={cn('w-64 rounded-xl p-1.5', contentClassName)}
            >
                {children}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

/** The small heading at the top of a selection menu. */
export function TaskSelectionMenuHeading({
    children,
}: {
    children: ReactNode;
}) {
    return (
        <DropdownMenuLabel className="px-2 pt-1 pb-1.5 text-xs font-semibold text-muted-foreground">
            {children}
        </DropdownMenuLabel>
    );
}

/** A count on the right of a menu row: how many selected tasks have it. */
export function TaskSelectionMenuCount({ count }: { count: number }) {
    if (count === 0) {
        return null;
    }

    return (
        <span className="ml-auto text-xs text-muted-foreground tabular-nums">
            {count}
        </span>
    );
}

/** A footnote under a selection menu's choices. */
export function TaskSelectionMenuFootnote({
    children,
}: {
    children: ReactNode;
}) {
    return (
        <p className="mt-1 border-t border-border px-2 pt-2 pb-1 text-xs text-muted-foreground">
            {children}
        </p>
    );
}
