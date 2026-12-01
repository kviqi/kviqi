import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { SprintLengthInput } from '@/components/containers/sprint-length-input';
import { SprintRangeNote } from '@/components/containers/sprint-range-note';
import { StatusSetPicker } from '@/components/containers/status-set-picker';
import type { TNavigationStatusSetData } from '@/components/containers/types';
import { DialogFormField } from '@/components/dialog-form-field';
import { DialogFormFooter } from '@/components/dialog-form-footer';
import { Input } from '@/components/ui/input';
import { store as storeSprintSeries } from '@/routes/sprint-series';

export interface ICreateSprintSeriesFormProps {
    statusSets: TNavigationStatusSetData[];
    statusSetKey: string;
    onStatusSetChange(key: string): void;
    onCreated(): void;
    onCancel(): void;
}

function todayDateInputValue(): string {
    return new Date().toISOString().slice(0, 10);
}

/**
 * Makes a sprint series: its name and status set, and when and how long the
 * first sprint runs.
 */
export function CreateSprintSeriesForm({
    statusSets,
    statusSetKey,
    onStatusSetChange,
    onCreated,
    onCancel,
}: ICreateSprintSeriesFormProps) {
    const [startDate, setStartDate] = useState(todayDateInputValue);
    const [lengthDays, setLengthDays] = useState('14');
    const [firstSprintName, setFirstSprintName] = useState('');

    return (
        <Form
            {...storeSprintSeries.form()}
            disableWhileProcessing
            onSuccess={() => {
                toast.success('Sprint series created');
                onCreated();
            }}
            className="grid gap-3.5"
        >
            {({ processing, errors }) => (
                <>
                    <input
                        type="hidden"
                        name="status_set_key"
                        value={statusSetKey}
                    />

                    <DialogFormField
                        label="Series name"
                        htmlFor="sprint-series-name"
                        error={errors.name}
                    >
                        <Input
                            id="sprint-series-name"
                            name="name"
                            required
                            autoFocus
                        />
                    </DialogFormField>

                    <DialogFormField
                        label="Status set"
                        htmlFor="sprint-series-status-set"
                        error={errors.status_set_key}
                    >
                        <StatusSetPicker
                            id="sprint-series-status-set"
                            statusSets={statusSets}
                            value={statusSetKey}
                            onChange={onStatusSetChange}
                            disabled={statusSets.length === 0}
                        />
                    </DialogFormField>

                    <div className="grid gap-3 sm:grid-cols-2">
                        <DialogFormField
                            label="First sprint start"
                            htmlFor="sprint-series-start-date"
                            error={errors.start_date}
                        >
                            <Input
                                id="sprint-series-start-date"
                                name="start_date"
                                type="date"
                                value={startDate}
                                onChange={(event) =>
                                    setStartDate(event.target.value)
                                }
                                required
                            />
                        </DialogFormField>
                        <DialogFormField
                            label="Sprint length"
                            htmlFor="sprint-series-length"
                            error={errors.length_days}
                        >
                            <SprintLengthInput
                                id="sprint-series-length"
                                value={lengthDays}
                                onChange={setLengthDays}
                            />
                        </DialogFormField>
                    </div>

                    <DialogFormField
                        label="First sprint name"
                        htmlFor="sprint-series-first-name"
                        error={errors.first_sprint_name}
                    >
                        <Input
                            id="sprint-series-first-name"
                            name="first_sprint_name"
                            placeholder="Sprint 1"
                            value={firstSprintName}
                            onChange={(event) =>
                                setFirstSprintName(event.target.value)
                            }
                        />
                    </DialogFormField>

                    <SprintRangeNote
                        startDate={startDate}
                        lengthDays={Number(lengthDays)}
                        sprintName={firstSprintName.trim() || 'Sprint 1'}
                    />

                    <DialogFormFooter
                        submitLabel="Create series"
                        processing={processing}
                        canSubmit={statusSets.length > 0}
                        onCancel={onCancel}
                    />
                </>
            )}
        </Form>
    );
}
