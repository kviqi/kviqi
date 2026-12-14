import { usePage } from '@inertiajs/react';
import {
    ArrowRightLeft,
    ListPlus,
    MoreHorizontal,
    Rocket,
    Trash2,
} from 'lucide-react';
import { TASK_SHEET_ICON_BUTTON_CLASS } from '@/components/containers/task-detail-panel.constants';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { isGuest } from '@/lib/can-manage-stack';

export interface ITaskSheetMoreActions {
    canMove: boolean;
    showBacklogPromotionActions: boolean;
    isBusy: boolean;
    isMoving: boolean;
    isPromoting: boolean;
    onAddToTodos(): void;
    onOpenMove(): void;
    onPromoteToSprint(target: App.Enums.PromoteBacklogTarget): void;
    /** Opens the dialog that asks before deleting the task. */
    onOpenDelete(): void;
}

export interface ITaskSheetMoreMenuProps {
    actions: ITaskSheetMoreActions;
}

/**
 * The sheet's less frequent actions: add to my todos, move, the backlog's
 * add-to-sprint actions, and delete, last and set apart. Guests can't delete
 * tasks, so they don't get delete.
 */
export function TaskSheetMoreMenu({ actions }: ITaskSheetMoreMenuProps) {
    const canDelete = !isGuest(usePage().props.auth.user);

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                type="button"
                aria-label="More task actions"
                className={TASK_SHEET_ICON_BUTTON_CLASS}
            >
                <MoreHorizontal className="size-[18px]" aria-hidden />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="z-[60] w-56">
                <DropdownMenuItem
                    disabled={actions.isBusy}
                    onSelect={actions.onAddToTodos}
                >
                    <ListPlus aria-hidden />
                    Add to my todos
                </DropdownMenuItem>
                {actions.canMove ? (
                    <DropdownMenuItem
                        disabled={actions.isBusy}
                        onSelect={actions.onOpenMove}
                    >
                        <ArrowRightLeft aria-hidden />
                        {actions.isMoving ? 'Moving...' : 'Move to…'}
                    </DropdownMenuItem>
                ) : null}
                {actions.showBacklogPromotionActions ? (
                    <>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            disabled={actions.isBusy}
                            onSelect={() =>
                                actions.onPromoteToSprint('current')
                            }
                        >
                            <Rocket aria-hidden />
                            {actions.isPromoting
                                ? 'Adding...'
                                : 'Add to current sprint'}
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            disabled={actions.isBusy}
                            onSelect={() =>
                                actions.onPromoteToSprint('upcoming')
                            }
                        >
                            <Rocket aria-hidden />
                            Add to upcoming sprint
                        </DropdownMenuItem>
                    </>
                ) : null}
                {canDelete ? (
                    <>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            variant="destructive"
                            disabled={actions.isBusy}
                            onSelect={actions.onOpenDelete}
                        >
                            <Trash2 aria-hidden />
                            Delete task
                        </DropdownMenuItem>
                    </>
                ) : null}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
