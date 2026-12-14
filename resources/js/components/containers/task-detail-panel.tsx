import { usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { mapTaskDataToContainerTaskData } from '@/components/containers/map-task-data-to-container-task';
import { TaskDetail } from '@/components/containers/task-detail';
import { TaskSheetForm } from '@/components/containers/task-sheet-form';
import type {
    TContainerData,
    TContainerTaskData,
    TSidebarContainerData,
} from '@/components/containers/types';
import { useTaskDetailActions } from '@/hooks/use-task-detail-actions';
import type { TTaskSubtaskData } from '@/hooks/use-task-subtasks';
import type { Auth } from '@/types';

type PageProps = {
    sidebar: {
        containers: TSidebarContainerData[];
    };
};

export interface ITaskDetailPanelProps {
    task: TContainerTaskData;
    container: TContainerData;
    onClose(): void;
    onRegisterCloseRequest?(handler: () => void): void;
    onNestedLayerChange?(open: boolean): void;
    titleId?: string;
    descriptionId?: string;
}

export function TaskDetailPanel({
    task,
    container,
    onClose,
    onRegisterCloseRequest,
    onNestedLayerChange,
    titleId,
    descriptionId,
}: ITaskDetailPanelProps) {
    const { auth, sidebar } = usePage<PageProps & { auth: Auth }>().props;
    const actions = useTaskDetailActions(task, container.public_id, onClose);
    const [nestedTask, setNestedTask] = useState<TContainerTaskData | null>(
        null,
    );
    const [subtasksRefreshToken, setSubtasksRefreshToken] = useState(0);
    const nestedCloseRequestRef = useRef<() => void>(() => {});

    useEffect(() => {
        onNestedLayerChange?.(nestedTask !== null);
    }, [nestedTask, onNestedLayerChange]);

    useEffect(() => {
        return () => {
            onNestedLayerChange?.(false);
        };
    }, [onNestedLayerChange]);

    const handleRegisterNestedCloseRequest = (handler: () => void): void => {
        nestedCloseRequestRef.current = handler;
    };

    const containerOptions = sidebar.containers.some(
        (item) => item.public_id === container.public_id,
    )
        ? sidebar.containers
        : [
              ...sidebar.containers,
              {
                  public_id: container.public_id,
                  name: container.name,
                  type: container.type,
                  sprint_series: container.sprint_series,
                  sprint_series_role: null,
              },
          ];

    const viewedContainerMeta = containerOptions.find(
        (item) => item.public_id === container.public_id,
    );
    const mainContainerMeta = containerOptions.find(
        (item) => item.public_id === task.main_container.public_id,
    );
    const showBacklogPromotionActions =
        !task.is_subtask &&
        viewedContainerMeta?.sprint_series_role === 'backlog' &&
        mainContainerMeta?.sprint_series_role === 'backlog' &&
        task.main_container.public_id === container.public_id;

    const handleOpenSubtask = (subtask: TTaskSubtaskData): void => {
        setNestedTask(mapTaskDataToContainerTaskData(subtask, container));
    };

    const handleNestedOpenChange = (open: boolean): void => {
        if (!open) {
            setNestedTask(null);
            setSubtasksRefreshToken((current) => current + 1);
        }
    };

    return (
        <>
            <div className="flex min-h-0 flex-1 flex-col overflow-hidden bg-background">
                <TaskSheetForm
                    key={task.public_id}
                    task={task}
                    container={container}
                    moveContainerOptions={containerOptions}
                    currentUser={auth.user}
                    isSaving={actions.isSaving}
                    isMoving={actions.isMoving}
                    isPromoting={actions.isPromoting}
                    isDeleting={actions.isDeleting}
                    showBacklogPromotionActions={showBacklogPromotionActions}
                    onSave={actions.save}
                    onMove={actions.move}
                    onPromoteToSprint={actions.promoteToSprint}
                    onDelete={actions.remove}
                    onClose={onClose}
                    onRegisterCloseRequest={onRegisterCloseRequest}
                    titleId={titleId}
                    descriptionId={descriptionId}
                    onOpenSubtask={handleOpenSubtask}
                    subtasksRefreshToken={subtasksRefreshToken}
                    isNestedOpen={nestedTask !== null}
                />
            </div>
            <TaskDetail
                task={nestedTask}
                container={container}
                open={nestedTask !== null}
                onOpenChange={handleNestedOpenChange}
                onCloseRequest={() => nestedCloseRequestRef.current()}
                onRegisterCloseRequest={handleRegisterNestedCloseRequest}
                nested
            />
        </>
    );
}
