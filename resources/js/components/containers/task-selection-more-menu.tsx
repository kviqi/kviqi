import { Link2, MoreHorizontal, Trash2 } from 'lucide-react';
import { TaskSelectionBarMenu } from '@/components/containers/task-selection-bar-menu';
import { TaskSelectionPointsSubmenu } from '@/components/containers/task-selection-points-submenu';
import { TaskSelectionTagsSubmenu } from '@/components/containers/task-selection-tags-submenu';
import type { TContainerTaskData } from '@/components/containers/types';
import {
    DropdownMenuItem,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import type { IBulkTaskActions } from '@/hooks/use-bulk-task-actions';
import { copyWithToast } from '@/hooks/use-clipboard';
import { plural } from '@/lib/plural';
import { show as showTask } from '@/routes/tasks';

export interface ITaskSelectionMoreMenuProps {
    containerPublicId: string;
    tasks: TContainerTaskData[];
    actions: IBulkTaskActions;
    onDelete(): void;
}

/** Copies a link to each selected task, one per line. */
export function copyTaskLinks(tasks: TContainerTaskData[]): void {
    void copyWithToast(
        tasks
            .map(
                (task) =>
                    `${window.location.origin}${showTask.url({ task: task.public_id })}`,
            )
            .join('\n'),
        tasks.length === 1 ? 'Link' : 'Links',
    );
}

/** ⋯: Tags, Points, Copy links, and Delete. */
export function TaskSelectionMoreMenu({
    containerPublicId,
    tasks,
    actions,
    onDelete,
}: ITaskSelectionMoreMenuProps) {
    return (
        <TaskSelectionBarMenu
            icon={MoreHorizontal}
            label="More actions"
            iconOnly
            contentClassName="w-56"
        >
            <TaskSelectionTagsSubmenu
                containerPublicId={containerPublicId}
                tasks={tasks}
                onToggle={actions.setTag}
            />
            <TaskSelectionPointsSubmenu
                tasks={tasks}
                onSelect={actions.setPoints}
            />
            <DropdownMenuItem onSelect={() => copyTaskLinks(tasks)}>
                <Link2 aria-hidden />
                Copy links
            </DropdownMenuItem>
            <DropdownMenuSeparator />
            <DropdownMenuItem variant="destructive" onSelect={onDelete}>
                <Trash2 aria-hidden />
                Delete {plural(tasks.length, 'task')}…
            </DropdownMenuItem>
        </TaskSelectionBarMenu>
    );
}
