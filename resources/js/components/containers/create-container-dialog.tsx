import { useState } from 'react';
import { CreateContainerForm } from '@/components/containers/create-container-form';
import { CreateSprintSeriesForm } from '@/components/containers/create-sprint-series-form';
import type { TNavigationStatusSetData } from '@/components/containers/types';
import { SegmentedControl } from '@/components/segmented-control';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

/** What the "New…" dialog makes. */
export type TCreateKind = 'project' | 'list' | 'sprint-series';

const CREATE_KINDS: Record<
    TCreateKind,
    { label: string; title: string; description: string }
> = {
    project: {
        label: 'Project',
        title: 'New project',
        description: 'A board of tasks with its own statuses and dates.',
    },
    list: {
        label: 'List',
        title: 'New list',
        description: 'A simple list of tasks with its own statuses.',
    },
    'sprint-series': {
        label: 'Sprint series',
        title: 'New sprint series',
        description: 'Makes a backlog, its statuses and your first sprint.',
    },
};

const KIND_OPTIONS = (Object.keys(CREATE_KINDS) as TCreateKind[]).map(
    (value) => ({
        value,
        label: CREATE_KINDS[value].label,
    }),
);

export interface ICreateContainerDialogProps {
    open: boolean;
    /** The type the switch starts on, from the menu item that opened it. */
    initialKind: TCreateKind;
    statusSets: TNavigationStatusSetData[];
    onOpenChange(open: boolean): void;
}

interface ICreateContainerDialogBodyProps {
    initialKind: TCreateKind;
    statusSets: TNavigationStatusSetData[];
    onClose(): void;
}

/** Mounted each time the dialog opens, so it starts on the chosen type. */
function CreateContainerDialogBody({
    initialKind,
    statusSets,
    onClose,
}: ICreateContainerDialogBodyProps) {
    const [kind, setKind] = useState<TCreateKind>(initialKind);
    const [statusSetKey, setStatusSetKey] = useState(statusSets[0]?.key ?? '');
    const { title, description } = CREATE_KINDS[kind];

    return (
        <>
            <DialogHeader>
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>{description}</DialogDescription>
            </DialogHeader>

            <SegmentedControl<TCreateKind>
                value={kind}
                options={KIND_OPTIONS}
                onChange={setKind}
                aria-label="What to make"
                className="flex w-full sm:w-max"
            />

            {kind === 'sprint-series' ? (
                <CreateSprintSeriesForm
                    statusSets={statusSets}
                    statusSetKey={statusSetKey}
                    onStatusSetChange={setStatusSetKey}
                    onCreated={onClose}
                    onCancel={onClose}
                />
            ) : (
                <CreateContainerForm
                    key={kind}
                    containerType={kind}
                    statusSets={statusSets}
                    statusSetKey={statusSetKey}
                    onStatusSetChange={setStatusSetKey}
                    onCreated={onClose}
                    onCancel={onClose}
                />
            )}
        </>
    );
}

/**
 * One "New…" dialog for a project, a list or a sprint series, with a switch
 * at the top between them.
 */
export function CreateContainerDialog({
    open,
    initialKind,
    statusSets,
    onOpenChange,
}: ICreateContainerDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <CreateContainerDialogBody
                    initialKind={initialKind}
                    statusSets={statusSets}
                    onClose={() => onOpenChange(false)}
                />
            </DialogContent>
        </Dialog>
    );
}
