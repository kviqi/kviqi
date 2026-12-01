import { PanelRight, Square } from 'lucide-react';
import { SegmentedControl } from '@/components/segmented-control';
import type { ISegmentedControlOption } from '@/components/segmented-control';
import { useTaskViewPreference } from '@/hooks/use-task-view-preference';
import type { TTaskViewPreference } from '@/hooks/use-task-view-preference';

const TASK_VIEW_OPTIONS: ISegmentedControlOption<TTaskViewPreference>[] = [
    { value: 'sheet', icon: PanelRight, label: 'Side sheet' },
    { value: 'modal', icon: Square, label: 'Modal' },
];

export interface ITaskViewPreferenceTabsProps {
    /** The id of the label that names the switch. */
    labelledBy: string;
}

/** Side sheet or modal for task details. Saves as you pick. */
export function TaskViewPreferenceTabs({
    labelledBy,
}: ITaskViewPreferenceTabsProps) {
    const { taskViewPreference, updateTaskViewPreference } =
        useTaskViewPreference();

    return (
        <SegmentedControl
            value={taskViewPreference}
            options={TASK_VIEW_OPTIONS}
            onChange={updateTaskViewPreference}
            aria-labelledby={labelledBy}
        />
    );
}
