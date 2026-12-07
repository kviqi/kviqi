import { Plus } from 'lucide-react';
import { ContainerMemberAvatars } from '@/components/containers/container-member-avatars';
import {
    sprintPointTotals,
    sprintScheduleLabel,
} from '@/components/containers/container-sprint-dates';
import { ContainerSprintProgress } from '@/components/containers/container-sprint-progress';
import type {
    TContainerData,
    TStatusSummary,
} from '@/components/containers/types';
import {
    BookmarkToggle,
    ProjectBookmarkToggle,
} from '@/components/sidebar/bookmark-toggle';
import { Button } from '@/components/ui/button';
import { useNow } from '@/hooks/use-now';
import { initialsToneClass } from '@/lib/avatar-tone';
import { cn } from '@/lib/utils';

export interface IContainerPageHeaderProps {
    container: TContainerData;
    /** A sprint's statuses, for its points. Left out where no tasks are shown. */
    statusSummaries?: TStatusSummary[];
    includeDone?: boolean;
    /** A saved view's filters leave tasks out, so the sprint's points would be wrong. */
    isFiltered?: boolean;
    /** Starts a new task in the first open status; left out when none can be added. */
    onNewTask?(): void;
}

/** The container's color, name and description (or sprint schedule), people and "New task". */
export function ContainerPageHeader({
    container,
    statusSummaries = [],
    includeDone = false,
    isFiltered = false,
    onNewTask,
}: IContainerPageHeaderProps) {
    const now = useNow();
    const isSprint = container.type === 'sprint';
    const schedule = isSprint
        ? sprintScheduleLabel(container.start_date, container.end_date, now)
        : null;
    const points = isFiltered
        ? { done: 0, total: 0 }
        : sprintPointTotals(container.status_set.statuses, statusSummaries);
    const description =
        container.show_description && container.description
            ? container.description
            : isSprint
              ? null
              : summaryLine(container);

    return (
        <header className="flex flex-wrap items-start gap-x-3.5 gap-y-3">
            <span
                aria-hidden
                className={cn(
                    'flex size-10 shrink-0 items-center justify-center rounded-[10px] text-lg font-bold text-avatar-foreground',
                    initialsToneClass(container.public_id),
                )}
            >
                {container.name.trim().charAt(0).toUpperCase()}
            </span>
            <div className="min-w-0 flex-1">
                {container.sprint_series ? (
                    <p className="text-[12.5px] font-semibold text-muted-foreground">
                        {container.sprint_series.name}
                    </p>
                ) : null}
                <h1 className="text-[22px] leading-tight font-bold text-foreground">
                    {container.name}
                </h1>
                {isSprint && (schedule || points.total > 0) ? (
                    <div className="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1.5">
                        {schedule ? (
                            <span className="rounded-md bg-muted px-2 py-[3px] text-[12.5px] font-medium text-foreground/80">
                                {schedule}
                            </span>
                        ) : null}
                        <ContainerSprintProgress
                            done={points.done}
                            total={points.total}
                            includeDone={includeDone}
                        />
                    </div>
                ) : null}
                {description ? (
                    <p className="mt-1 line-clamp-2 max-w-3xl text-sm whitespace-pre-wrap text-muted-foreground">
                        {description}
                    </p>
                ) : null}
            </div>
            <div className="flex items-center gap-3">
                <ContainerMemberAvatars members={container.users} />
                {container.type === 'project' ? (
                    <ProjectBookmarkToggle
                        projectPublicId={container.public_id}
                    />
                ) : (
                    <BookmarkToggle
                        kind="container"
                        targetPublicId={container.public_id}
                    />
                )}
                {onNewTask ? (
                    <Button
                        type="button"
                        onClick={onNewTask}
                        className="h-[34px] rounded-lg px-3.5 font-semibold"
                    >
                        <Plus strokeWidth={2.4} />
                        New task
                    </Button>
                ) : null}
            </div>
        </header>
    );
}

function summaryLine(container: TContainerData): string {
    const people = container.users.length;

    const activeTasks = container.open_task_count;

    return `${activeTasks} active ${activeTasks === 1 ? 'task' : 'tasks'} · ${people} ${people === 1 ? 'person' : 'people'}`;
}
