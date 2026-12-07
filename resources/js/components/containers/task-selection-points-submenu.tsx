import { Hash } from 'lucide-react';
import { SPRINT_POINT_OPTIONS } from '@/components/containers/sprint-point-options';
import { TaskSelectionMenuCount } from '@/components/containers/task-selection-bar-menu';
import type { TContainerTaskData } from '@/components/containers/types';
import {
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
} from '@/components/ui/dropdown-menu';

export interface ITaskSelectionPointsSubmenuProps {
    tasks: TContainerTaskData[];
    /** `null` clears the points. */
    onSelect(points: number | null): void;
}

/** The sprint point options, then no points, with how many tasks have each. */
export function TaskSelectionPointsItems({
    tasks,
    onSelect,
}: ITaskSelectionPointsSubmenuProps) {
    const countOf = (points: number | null): number =>
        tasks.filter((task) => task.sprint_points === points).length;

    return (
        <>
            {SPRINT_POINT_OPTIONS.map((option) => {
                const points = Number(option);

                return (
                    <DropdownMenuItem
                        key={option}
                        onSelect={() => onSelect(points)}
                    >
                        <span className="flex-1 tabular-nums">{option}</span>
                        <TaskSelectionMenuCount count={countOf(points)} />
                    </DropdownMenuItem>
                );
            })}
            <DropdownMenuSeparator />
            <DropdownMenuItem onSelect={() => onSelect(null)}>
                <span className="flex-1">No points</span>
                <TaskSelectionMenuCount count={countOf(null)} />
            </DropdownMenuItem>
        </>
    );
}

/** Points › in the More menu. */
export function TaskSelectionPointsSubmenu(
    props: ITaskSelectionPointsSubmenuProps,
) {
    return (
        <DropdownMenuSub>
            <DropdownMenuSubTrigger>
                <Hash aria-hidden className="size-4 text-muted-foreground" />
                Points
            </DropdownMenuSubTrigger>
            <DropdownMenuSubContent className="max-h-72 w-40 overflow-y-auto rounded-xl p-1.5">
                <TaskSelectionPointsItems {...props} />
            </DropdownMenuSubContent>
        </DropdownMenuSub>
    );
}
