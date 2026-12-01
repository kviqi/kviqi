import { useId } from 'react';
import type {
    ITaskSheetFormState,
    TTaskSheetField,
} from '@/components/containers/build-task-update-payload';
import { buildSprintPointSelectOptions } from '@/components/containers/sprint-point-options';
import type {
    TTaskPriority,
    TTaskRoi,
} from '@/components/containers/task-priority-options';
import {
    PROPERTY_VALUE_CLASS,
    PropertyCell,
    PropertySelect,
} from '@/components/containers/task-property-controls';
import {
    noneToEmpty,
    PRIORITY_OPTIONS,
    ROI_OPTIONS,
} from '@/components/containers/task-property-options';
import { TaskSheetOtherContainers } from '@/components/containers/task-sheet-other-containers';
import { TaskTagPicker } from '@/components/containers/task-tag-picker';
import { TimeEstimateInput } from '@/components/containers/time-estimate-input';
import type {
    TContainerData,
    TContainerTaskData,
} from '@/components/containers/types';
import { Input } from '@/components/ui/input';
import { useTaskViewPreference } from '@/hooks/use-task-view-preference';
import { cn } from '@/lib/utils';

export interface ITaskPropertyGridProps {
    task: TContainerTaskData;
    container: TContainerData;
    form: ITaskSheetFormState;
    /** Fields changed since the last save, tinted until saved. */
    changedFields: TTaskSheetField[];
    onFieldChange<K extends keyof ITaskSheetFormState>(
        key: K,
        value: ITaskSheetFormState[K],
    ): void;
}

/**
 * The properties as small labels over values: four columns in the sheet, a
 * row of eight in the modal, two on phones. Type and due date are chips.
 */
export function TaskPropertyGrid({
    task,
    container,
    form,
    changedFields,
    onFieldChange,
}: ITaskPropertyGridProps) {
    const idPrefix = useId();
    const fieldId = (name: string): string => `${idPrefix}-${name}`;
    const isEdited = (field: TTaskSheetField): boolean =>
        changedFields.includes(field);
    const { taskViewPreference } = useTaskViewPreference();

    return (
        <dl
            className={cn(
                '-mx-3 grid grid-cols-2 gap-0.5 @md/details:grid-cols-4',
                taskViewPreference === 'modal' && '@2xl/details:grid-cols-8',
            )}
        >
            <PropertyCell
                label="Priority"
                htmlFor={fieldId('priority')}
                isEdited={isEdited('priority')}
            >
                <PropertySelect
                    id={fieldId('priority')}
                    value={form.priority || 'none'}
                    options={PRIORITY_OPTIONS}
                    onValueChange={(value) =>
                        onFieldChange(
                            'priority',
                            noneToEmpty<TTaskPriority>(value),
                        )
                    }
                />
            </PropertyCell>
            <PropertyCell label="Estimate" isEdited={isEdited('timeEstimate')}>
                <TimeEstimateInput
                    value={form.timeEstimate}
                    onChange={(value) => onFieldChange('timeEstimate', value)}
                    placeholder="Add"
                    className={PROPERTY_VALUE_CLASS}
                />
            </PropertyCell>
            <PropertyCell
                label="Points"
                htmlFor={fieldId('points')}
                isEdited={isEdited('sprintPoints')}
            >
                <PropertySelect
                    id={fieldId('points')}
                    value={form.sprintPoints || 'none'}
                    options={buildSprintPointSelectOptions(form.sprintPoints)}
                    onValueChange={(value) =>
                        onFieldChange('sprintPoints', value)
                    }
                />
            </PropertyCell>
            <PropertyCell
                label="Team"
                htmlFor={fieldId('team')}
                isEdited={isEdited('teamKey')}
            >
                <Input
                    id={fieldId('team')}
                    value={form.teamKey}
                    onChange={(event) =>
                        onFieldChange('teamKey', event.target.value)
                    }
                    placeholder={task.team?.name ?? 'Add'}
                    className={PROPERTY_VALUE_CLASS}
                />
            </PropertyCell>
            <PropertyCell label="Also in">
                <TaskSheetOtherContainers task={task} />
            </PropertyCell>
            <PropertyCell
                label="ROI"
                htmlFor={fieldId('roi')}
                isEdited={isEdited('roi')}
            >
                <PropertySelect
                    id={fieldId('roi')}
                    value={form.roi || 'none'}
                    options={ROI_OPTIONS}
                    onValueChange={(value) =>
                        onFieldChange('roi', noneToEmpty<TTaskRoi>(value))
                    }
                />
            </PropertyCell>
            <PropertyCell label="Tags" className="col-span-2">
                <div className="-mx-3 -my-1 min-w-0 flex-1 rounded-md focus-within:ring-2 focus-within:ring-ring">
                    <TaskTagPicker
                        containerPublicId={container.public_id}
                        taskPublicId={task.public_id}
                        tags={task.tags}
                    />
                </div>
            </PropertyCell>
        </dl>
    );
}
