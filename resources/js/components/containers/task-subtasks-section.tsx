import { router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useId, useState } from 'react';
import { toast } from 'sonner';
import { TaskSheetSectionHeading } from '@/components/containers/task-sheet-section-heading';
import { TaskSubtaskDraftInput } from '@/components/containers/task-subtask-draft-input';
import { TaskSubtaskRow } from '@/components/containers/task-subtask-row';
import type { TContainerData } from '@/components/containers/types';
import { Skeleton } from '@/components/ui/skeleton';
import type { TTaskSubtaskData } from '@/hooks/use-task-subtasks';
import { useTaskSubtasks } from '@/hooks/use-task-subtasks';
import { destroy as destroyTask } from '@/routes/tasks';
import { store as storeSubtask } from '@/routes/tasks/subtasks';

export interface ITaskSubtasksSectionProps {
    parentTaskPublicId: string;
    container: TContainerData;
    enabled: boolean;
    onOpenSubtask?(subtask: TTaskSubtaskData): void;
    refreshToken?: number;
}

export function TaskSubtasksSection({
    parentTaskPublicId,
    container,
    enabled,
    onOpenSubtask,
    refreshToken = 0,
}: ITaskSubtasksSectionProps) {
    const headingId = useId();
    const { subtasks, isLoading, refetch } = useTaskSubtasks(
        parentTaskPublicId,
        enabled,
        refreshToken,
    );
    const [draft, setDraft] = useState('');

    const countedSubtasks = subtasks.filter(
        (subtask) => subtask.status.type !== 'closed',
    );
    const doneCount = countedSubtasks.filter(
        (subtask) => subtask.status.type === 'done',
    ).length;
    const totalCount = countedSubtasks.length;
    const progressPercent =
        totalCount > 0 ? Math.round((doneCount / totalCount) * 100) : 0;

    const handleCommitDraft = (fallbackTitle: string): void => {
        const title = draft.trim() || fallbackTitle;

        if (!title) {
            return;
        }

        router.post(
            storeSubtask.url({ task: parentTaskPublicId }),
            { type: 'task', title },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    setDraft('');
                    void refetch();
                },
                onError: () => toast.error('Could not add subtask'),
            },
        );
    };

    const handleRemove = (subtask: TTaskSubtaskData): void => {
        router.delete(destroyTask.url({ task: subtask.public_id }), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => void refetch(),
            onError: () => toast.error('Could not remove subtask'),
        });
    };

    return (
        <section aria-labelledby={headingId}>
            <div className="mb-1 flex items-center gap-2.5">
                <TaskSheetSectionHeading id={headingId}>
                    Subtasks
                </TaskSheetSectionHeading>
                {totalCount > 0 ? (
                    <>
                        <span className="text-[12.5px] text-muted-foreground">
                            {doneCount} of {totalCount}
                        </span>
                        <div
                            role="progressbar"
                            aria-label="Subtasks done"
                            aria-valuemin={0}
                            aria-valuemax={100}
                            aria-valuenow={progressPercent}
                            className="h-1 w-[120px] overflow-hidden rounded-full bg-muted"
                        >
                            <div
                                className="h-full bg-messages-done transition-[width] duration-200"
                                style={{ width: `${progressPercent}%` }}
                            />
                        </div>
                    </>
                ) : null}
                <span className="flex-1" />
                <button
                    type="button"
                    onClick={() => handleCommitDraft('New subtask')}
                    className="inline-flex h-7 items-center gap-1 rounded-[7px] px-1.5 text-[13px] font-semibold text-primary transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <Plus className="size-3.5" aria-hidden />
                    Add
                </button>
            </div>

            {isLoading ? (
                <div className="space-y-2 px-2 py-1.5">
                    <Skeleton className="h-6 w-3/4" />
                    <Skeleton className="h-6 w-1/2" />
                </div>
            ) : (
                <ul>
                    {subtasks.map((subtask) => (
                        <TaskSubtaskRow
                            key={subtask.public_id}
                            subtask={subtask}
                            statuses={
                                subtask.main_container.public_id ===
                                container.public_id
                                    ? container.status_set.statuses
                                    : null
                            }
                            onStatusChanged={() => void refetch()}
                            onOpen={onOpenSubtask}
                            onRemove={handleRemove}
                        />
                    ))}
                </ul>
            )}

            <TaskSubtaskDraftInput
                value={draft}
                onChange={setDraft}
                onCommit={() => handleCommitDraft('')}
            />
        </section>
    );
}
