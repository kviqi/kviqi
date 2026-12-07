import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import { TaskSelectionBarMenu } from '@/components/containers/task-selection-bar-menu';
import type { TTaskSelectionMenuVariant } from '@/components/containers/task-selection-bar-menu';
import { TaskSelectionContainerPicker } from '@/components/containers/task-selection-container-picker';
import type { TTaskSelectionContainerMode } from '@/components/containers/task-selection-container-picker';
import type { TContainerData } from '@/components/containers/types';
import type { IBulkTaskActions } from '@/hooks/use-bulk-task-actions';
import { plural } from '@/lib/plural';

export interface ITaskSelectionContainerMenuProps {
    icon: LucideIcon;
    label: string;
    variant?: TTaskSelectionMenuVariant;
    /** Which way the picker starts: Move opens on "Move to", Add to list on "Also add to". */
    initialMode: TTaskSelectionContainerMode;
    container: TContainerData;
    taskCount: number;
    actions: IBulkTaskActions;
}

function ContainerMenuBody({
    initialMode,
    container,
    taskCount,
    actions,
}: Omit<ITaskSelectionContainerMenuProps, 'icon' | 'label' | 'variant'>) {
    const [mode, setMode] = useState(initialMode);

    return (
        <TaskSelectionContainerPicker
            mode={{ value: mode, onChange: setMode }}
            excludedPublicIds={[container.public_id]}
            footnote={
                mode === 'move'
                    ? `Takes the ${plural(taskCount, 'task')} out of ${container.name}.`
                    : 'They stay here and also show in the list you pick.'
            }
            onPick={(target) => actions.toContainer(mode, target)}
        />
    );
}

/** The Move and Add to list buttons: one picker, opened on its own side. */
export function TaskSelectionContainerMenu({
    icon,
    label,
    variant,
    ...bodyProps
}: ITaskSelectionContainerMenuProps) {
    return (
        <TaskSelectionBarMenu
            icon={icon}
            label={label}
            variant={variant}
            contentClassName="w-80"
        >
            <ContainerMenuBody {...bodyProps} />
        </TaskSelectionBarMenu>
    );
}
