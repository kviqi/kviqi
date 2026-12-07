import { Tag } from 'lucide-react';
import {
    groupCheckState,
    TaskSelectionCheckItem,
} from '@/components/containers/task-selection-checkbox';
import { TaskTagBadges } from '@/components/containers/task-tag-badges';
import type { TContainerTaskData } from '@/components/containers/types';
import {
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
} from '@/components/ui/dropdown-menu';
import { Skeleton } from '@/components/ui/skeleton';
import { useTaskTagCatalog } from '@/hooks/use-task-tag-catalog';

type TTag = TContainerTaskData['tags'][number];

export interface ITaskSelectionTagsSubmenuProps {
    containerPublicId: string;
    tasks: TContainerTaskData[];
    onToggle(tag: TTag, add: boolean): void;
}

/**
 * The container's tags, each checked when every selected task has it and
 * dashed when some do. Clicking adds it to all, or takes it off all. Loads
 * the tags when shown.
 */
export function TaskSelectionTagItems({
    containerPublicId,
    tasks,
    onToggle,
}: ITaskSelectionTagsSubmenuProps) {
    const catalog = useTaskTagCatalog(containerPublicId, true);

    if (catalog.isLoading) {
        return (
            <div className="space-y-1 p-1">
                <Skeleton className="h-8 w-full" />
                <Skeleton className="h-8 w-full" />
            </div>
        );
    }

    if (catalog.tags.length === 0) {
        return (
            <p className="px-2 py-1.5 text-sm text-muted-foreground">
                No tags yet. Add them from a task.
            </p>
        );
    }

    return catalog.tags.map((tag) => (
        <TaskSelectionCheckItem
            key={tag.public_id}
            state={groupCheckState(
                tasks.filter((task) =>
                    task.tags.some(
                        (taskTag) => taskTag.public_id === tag.public_id,
                    ),
                ).length,
                tasks.length,
            )}
            onToggle={(add) => onToggle(tag, add)}
        >
            <TaskTagBadges tags={[tag]} className="flex-1" />
        </TaskSelectionCheckItem>
    ));
}

/** Tags › in the More menu. */
export function TaskSelectionTagsSubmenu(
    props: ITaskSelectionTagsSubmenuProps,
) {
    return (
        <DropdownMenuSub>
            <DropdownMenuSubTrigger>
                <Tag aria-hidden className="size-4 text-muted-foreground" />
                Tags
            </DropdownMenuSubTrigger>
            <DropdownMenuSubContent className="max-h-72 w-56 overflow-y-auto rounded-xl p-1.5">
                <TaskSelectionTagItems {...props} />
            </DropdownMenuSubContent>
        </DropdownMenuSub>
    );
}
