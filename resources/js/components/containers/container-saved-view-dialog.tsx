import { Form } from '@inertiajs/react';
import { toast } from 'sonner';
import {
    capitalize,
    TASK_PRIORITIES,
} from '@/components/containers/task-priority-options';
import {
    TASK_TYPE_LABELS,
    TASK_TYPES,
} from '@/components/containers/task-type-options';
import type {
    TContainerData,
    TContainerSavedViewData,
    TTeamData,
} from '@/components/containers/types';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    store as storeSavedView,
    update as updateSavedView,
} from '@/routes/containers/views';

interface IContainerSavedViewDialogProps {
    open: boolean;
    container: TContainerData;
    teams: TTeamData[];
    view: TContainerSavedViewData | null;
    onOpenChange(open: boolean): void;
}

export function ContainerSavedViewDialog({
    open,
    container,
    teams,
    view,
    onOpenChange,
}: IContainerSavedViewDialogProps) {
    const filters = view?.filters;
    const form =
        view === null
            ? storeSavedView.form(container.public_id)
            : updateSavedView.form({
                  container: container.public_id,
                  view: view.public_id,
              });

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {view === null ? 'New view' : 'Edit view'}
                    </DialogTitle>
                </DialogHeader>
                <Form
                    {...form}
                    key={view?.public_id ?? 'new'}
                    disableWhileProcessing
                    onSuccess={() => {
                        toast.success(
                            view === null ? 'View created' : 'View updated',
                        );
                        onOpenChange(false);
                    }}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="space-y-2">
                                <Label htmlFor="saved-view-name">Name</Label>
                                <Input
                                    id="saved-view-name"
                                    name="name"
                                    defaultValue={view?.name ?? ''}
                                    required
                                    maxLength={80}
                                />
                                <InputError message={errors.name} />
                            </div>
                            <fieldset className="space-y-2">
                                <legend className="text-sm font-medium">
                                    Layout
                                </legend>
                                <div className="flex gap-4">
                                    <LayoutChoice
                                        value="list"
                                        label="List"
                                        defaultChecked={
                                            (view?.layout ?? 'list') === 'list'
                                        }
                                    />
                                    <LayoutChoice
                                        value="board"
                                        label="Board"
                                        defaultChecked={
                                            view?.layout === 'board'
                                        }
                                    />
                                </div>
                                <InputError message={errors.layout} />
                            </fieldset>
                            <FilterGroup
                                title="Task type"
                                name="filters[types][]"
                                options={TASK_TYPES.map((type) => ({
                                    value: type,
                                    label: TASK_TYPE_LABELS[type],
                                }))}
                                selected={filters?.types ?? []}
                                error={errors['filters.types']}
                            />
                            <FilterGroup
                                title="Team"
                                name="filters[team_keys][]"
                                options={teams.map((team) => ({
                                    value: team.key,
                                    label: team.name,
                                }))}
                                selected={filters?.team_keys ?? []}
                                error={errors['filters.team_keys']}
                            />
                            <FilterGroup
                                title="Priority"
                                name="filters[priorities][]"
                                options={TASK_PRIORITIES.map((priority) => ({
                                    value: priority,
                                    label: capitalize(priority),
                                }))}
                                selected={filters?.priorities ?? []}
                                error={errors['filters.priorities']}
                            />
                            <FilterGroup
                                title="Assignee"
                                name="filters[assignee_emails][]"
                                options={container.users.map((user) => ({
                                    value: user.email,
                                    label: user.name,
                                }))}
                                selected={filters?.assignee_emails ?? []}
                                error={errors['filters.assignee_emails']}
                            />
                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Save view
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function LayoutChoice({
    value,
    label,
    defaultChecked,
}: {
    value: 'list' | 'board';
    label: string;
    defaultChecked: boolean;
}) {
    return (
        <label className="flex items-center gap-2 text-sm">
            <input
                type="radio"
                name="layout"
                value={value}
                defaultChecked={defaultChecked}
            />
            {label}
        </label>
    );
}

function FilterGroup({
    title,
    name,
    options,
    selected,
    error,
}: {
    title: string;
    name: string;
    options: { value: string; label: string }[];
    selected: string[];
    error?: string;
}) {
    if (options.length === 0) {
        return null;
    }

    return (
        <fieldset className="space-y-2">
            <legend className="text-sm font-medium">{title}</legend>
            <div className="flex flex-wrap gap-x-4 gap-y-2">
                {options.map((option) => (
                    <label
                        key={option.value}
                        className="flex items-center gap-2 text-sm"
                    >
                        <input
                            type="checkbox"
                            name={name}
                            value={option.value}
                            defaultChecked={selected.includes(option.value)}
                            className="size-4 rounded border-input"
                        />
                        {option.label}
                    </label>
                ))}
            </div>
            <InputError message={error} />
        </fieldset>
    );
}

export function describeSavedViewFilters(
    view: TContainerSavedViewData,
    teams: TTeamData[],
    members: TContainerData['users'],
): string | null {
    const filters = view.filters;
    const parts: string[] = [];

    if (filters.types.length > 0) {
        parts.push(
            `Type: ${filters.types.map((type) => (type in TASK_TYPE_LABELS ? TASK_TYPE_LABELS[type as keyof typeof TASK_TYPE_LABELS] : type)).join(', ')}`,
        );
    }

    if (filters.team_keys.length > 0) {
        const names = filters.team_keys.map(
            (key) => teams.find((team) => team.key === key)?.name ?? key,
        );
        parts.push(`Team: ${names.join(', ')}`);
    }

    if (filters.priorities.length > 0) {
        parts.push(
            `Priority: ${filters.priorities.map(capitalize).join(', ')}`,
        );
    }

    if (filters.assignee_emails.length > 0) {
        const names = filters.assignee_emails.map(
            (email) =>
                members.find((member) => member.email === email)?.name ?? email,
        );
        parts.push(`Assignee: ${names.join(', ')}`);
    }

    return parts.length > 0 ? parts.join(' · ') : null;
}
