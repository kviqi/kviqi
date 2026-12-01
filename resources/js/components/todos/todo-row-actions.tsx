import { AlarmClock, Pencil, Trash2 } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ComponentProps } from 'react';
import { RemindPresetMenuItems } from '@/components/remind-preset-menu-items';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

type TTodoData = App.Actions.Todo.Data.TodoData;

export interface ITodoRowActionHandlers {
    onEdit(todo: TTodoData): void;
    onDelete?(todo: TTodoData): void;
    onRemindLater?(todo: TTodoData, at: Date): void;
}

export interface ITodoRowActionsProps {
    todo: TTodoData;
    actions: ITodoRowActionHandlers;
    isBusy: boolean;
}

interface IRowIconButtonProps extends ComponentProps<'button'> {
    icon: LucideIcon;
    label: string;
}

function RowIconButton({
    icon: Icon,
    label,
    className,
    ...props
}: IRowIconButtonProps) {
    return (
        <button
            type="button"
            aria-label={label}
            title={label}
            className={cn(
                'inline-flex size-11 items-center justify-center rounded-[7px] text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50 md:size-[30px]',
                className,
            )}
            {...props}
        >
            <Icon className="size-[15px]" strokeWidth={1.8} aria-hidden />
        </button>
    );
}

/**
 * Edit, Remind me later and Delete for a todo row. They show on hover and on
 * focus with a mouse, and always on touch screens.
 */
export function TodoRowActions({
    todo,
    actions,
    isBusy,
}: ITodoRowActionsProps) {
    const { onEdit, onDelete, onRemindLater } = actions;

    return (
        <span className="inline-flex items-center gap-0.5 reveal-on-hover">
            <RowIconButton
                icon={Pencil}
                label={`Edit ${todo.title}`}
                disabled={isBusy}
                onClick={() => onEdit(todo)}
            />
            {onRemindLater && !todo.is_completed ? (
                <DropdownMenu>
                    <DropdownMenuTrigger asChild disabled={isBusy}>
                        <RowIconButton
                            icon={AlarmClock}
                            label="Remind me later"
                        />
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" className="w-56">
                        <DropdownMenuLabel>Remind me</DropdownMenuLabel>
                        <RemindPresetMenuItems
                            onPick={(at) => onRemindLater(todo, at)}
                        />
                    </DropdownMenuContent>
                </DropdownMenu>
            ) : null}
            {onDelete ? (
                <RowIconButton
                    icon={Trash2}
                    label={`Delete ${todo.title}`}
                    disabled={isBusy}
                    onClick={() => onDelete(todo)}
                    className="hover:text-destructive"
                />
            ) : null}
        </span>
    );
}
