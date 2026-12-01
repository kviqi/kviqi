import { Form } from '@inertiajs/react';
import { toast } from 'sonner';
import { StatusSetPicker } from '@/components/containers/status-set-picker';
import type { TNavigationStatusSetData } from '@/components/containers/types';
import { DialogFormField } from '@/components/dialog-form-field';
import { DialogFormFooter } from '@/components/dialog-form-footer';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { store as storeContainer } from '@/routes/containers';

type TCreateContainerType = 'project' | 'list';

export interface ICreateContainerFormProps {
    containerType: TCreateContainerType;
    statusSets: TNavigationStatusSetData[];
    statusSetKey: string;
    onStatusSetChange(key: string): void;
    onCreated(): void;
    onCancel(): void;
}

const CONTAINER_TYPE_LABELS: Record<TCreateContainerType, string> = {
    project: 'Project',
    list: 'List',
};

/** Makes a project or a list: name, description, status set and dates. */
export function CreateContainerForm({
    containerType,
    statusSets,
    statusSetKey,
    onStatusSetChange,
    onCreated,
    onCancel,
}: ICreateContainerFormProps) {
    const fieldId = (name: string): string => `${containerType}-${name}`;

    return (
        <Form
            {...storeContainer.form()}
            disableWhileProcessing
            onSuccess={() => {
                toast.success(
                    `${CONTAINER_TYPE_LABELS[containerType]} created`,
                );
                onCreated();
            }}
            className="grid gap-3.5"
        >
            {({ processing, errors }) => (
                <>
                    <input type="hidden" name="type" value={containerType} />
                    <input
                        type="hidden"
                        name="status_set_key"
                        value={statusSetKey}
                    />

                    <DialogFormField
                        label="Name"
                        htmlFor={fieldId('name')}
                        error={errors.name}
                    >
                        <Input
                            id={fieldId('name')}
                            name="name"
                            required
                            autoFocus
                        />
                    </DialogFormField>

                    <DialogFormField
                        label="Description"
                        htmlFor={fieldId('description')}
                        error={errors.description}
                    >
                        <Textarea
                            id={fieldId('description')}
                            name="description"
                            rows={3}
                            className="resize-none rounded-lg"
                        />
                    </DialogFormField>

                    <DialogFormField
                        label="Status set"
                        htmlFor={fieldId('status-set')}
                        error={errors.status_set_key}
                    >
                        <StatusSetPicker
                            id={fieldId('status-set')}
                            statusSets={statusSets}
                            value={statusSetKey}
                            onChange={onStatusSetChange}
                            disabled={statusSets.length === 0}
                        />
                    </DialogFormField>

                    <div className="grid gap-3 sm:grid-cols-2">
                        <DialogFormField
                            label="Start date"
                            htmlFor={fieldId('start-date')}
                            error={errors.start_date}
                        >
                            <Input
                                id={fieldId('start-date')}
                                name="start_date"
                                type="date"
                            />
                        </DialogFormField>
                        <DialogFormField
                            label="End date"
                            htmlFor={fieldId('end-date')}
                            error={errors.end_date}
                        >
                            <Input
                                id={fieldId('end-date')}
                                name="end_date"
                                type="date"
                            />
                        </DialogFormField>
                    </div>

                    <DialogFormFooter
                        submitLabel={`Create ${containerType}`}
                        processing={processing}
                        canSubmit={statusSets.length > 0}
                        onCancel={onCancel}
                    />
                </>
            )}
        </Form>
    );
}
