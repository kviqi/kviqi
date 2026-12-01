import { useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { useState } from 'react';
import { TaskListDragHandle } from '@/components/containers/task-list-drag-handle';
import { StatusColorPicker } from '@/components/status-sets/status-color-picker';
import { StatusNameField } from '@/components/status-sets/status-name-field';
import { StatusRowMenu } from '@/components/status-sets/status-row-menu';
import type { TStatusData } from '@/components/status-sets/types';
import { saveStatusChanges } from '@/lib/save-status-changes';
import { cn } from '@/lib/utils';

export interface IStatusBarProps {
    status: TStatusData;
    /** The first open status, where new tasks start. */
    isFirstOpen?: boolean;
    onDelete(): void;
}

/**
 * One status in its group: drag grip, color swatch, its name (click to
 * rename) and a "…" menu.
 */
export function StatusBar({
    status,
    isFirstOpen = false,
    onDelete,
}: IStatusBarProps) {
    const [isEditing, setIsEditing] = useState(false);
    const {
        attributes,
        listeners,
        setNodeRef,
        transform,
        transition,
        isDragging,
    } = useSortable({ id: status.key });

    return (
        <div
            ref={setNodeRef}
            style={{
                transform: CSS.Transform.toString(transform),
                transition,
            }}
            className={cn(
                'flex h-11 items-center gap-1.5 rounded-lg pr-1 pl-0.5 transition-colors hover:bg-muted/60 md:h-10 md:gap-2',
                isEditing && 'bg-muted/60 ring-1 ring-border ring-inset',
                isDragging && 'relative z-10 bg-card shadow-lg',
            )}
        >
            <TaskListDragHandle
                label={`Drag to reorder ${status.name}`}
                listeners={listeners}
                attributes={attributes}
                className="size-11 text-muted-foreground/60 hover:bg-transparent md:size-7"
            />
            <StatusColorPicker
                color={status.color}
                statusName={status.name}
                onChange={(color) => saveStatusChanges(status, { color })}
            />
            <StatusNameField
                name={status.name}
                isEditing={isEditing}
                onStartEditing={() => setIsEditing(true)}
                onSave={(name) => saveStatusChanges(status, { name })}
                onStopEditing={() => setIsEditing(false)}
            />
            {isFirstOpen ? (
                <span className="hidden shrink-0 rounded bg-primary/10 px-1.5 py-px text-[11.5px] font-semibold whitespace-nowrap text-primary sm:inline">
                    New tasks start here
                </span>
            ) : null}
            <div className="ml-auto">
                <StatusRowMenu
                    statusName={status.name}
                    onRename={() => setIsEditing(true)}
                    onDelete={onDelete}
                />
            </div>
        </div>
    );
}
