import { Link } from '@inertiajs/react';
import { ContainerDot } from '@/components/containers/container-dot';
import type { TContainerTaskData } from '@/components/containers/types';
import { show as showContainer } from '@/routes/containers';

export interface ITaskSheetOtherContainersProps {
    task: TContainerTaskData;
}

interface IContainerLinkProps {
    publicId: string;
    label: string;
}

function ContainerLink({ publicId, label }: IContainerLinkProps) {
    return (
        <Link
            href={showContainer(publicId)}
            className="inline-flex h-7 max-w-full items-center gap-1.5 rounded-md text-sm text-foreground hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none pointer-coarse:h-11"
        >
            <ContainerDot publicId={publicId} className="size-2" />
            <span className="truncate">{label}</span>
        </Link>
    );
}

/**
 * The task's other containers: its main one when viewed through another, or
 * the containers it is also placed in.
 */
export function TaskSheetOtherContainers({
    task,
}: ITaskSheetOtherContainersProps) {
    if (!task.is_main_container) {
        return task.main_container.is_hidden ? (
            <span className="truncate text-sm text-muted-foreground">
                Main is private
            </span>
        ) : (
            <ContainerLink
                publicId={task.main_container.public_id}
                label={`${task.main_container.name} (main)`}
            />
        );
    }

    if (task.secondary_placements.length === 0) {
        return <span className="text-sm text-muted-foreground">None</span>;
    }

    return (
        <ul className="flex min-w-0 flex-wrap gap-x-2.5">
            {task.secondary_placements.map((placement) => (
                <li key={placement.container.public_id} className="min-w-0">
                    <ContainerLink
                        publicId={placement.container.public_id}
                        label={`${placement.container.name} · ${placement.status.name}`}
                    />
                </li>
            ))}
        </ul>
    );
}
