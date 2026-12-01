import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { RoutineIntervalSelect } from '@/components/routines/routine-interval-select';
import { RoutineWeekdayToggles } from '@/components/routines/routine-weekday-toggles';
import { SegmentedControl } from '@/components/segmented-control';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { FORM_INPUT_SIZE_CLASS } from '@/lib/form-field-classes';
import { firstError, ROUTINE_FREQUENCY_OPTIONS } from '@/lib/routines';
import { cn } from '@/lib/utils';

type TRoutineScheduleData = App.Actions.Routine.Data.RoutineScheduleData;

export interface IRoutineScheduleFieldProps {
    value: TRoutineScheduleData;
    onChange(value: TRoutineScheduleData): void;
    /** The form's errors, keyed like `schedule.time`. */
    errors: Record<string, string | undefined>;
}

/** A number from an input, or null while it is empty. */
function numberOrNull(text: string): number | null {
    return text === '' ? null : Number(text);
}

/** When a routine runs: how often, then the hours, days or day of the month, and the time. */
export function RoutineScheduleField({
    value,
    onChange,
    errors,
}: IRoutineScheduleFieldProps) {
    const set = (changes: Partial<TRoutineScheduleData>): void =>
        onChange({ ...value, ...changes });
    const timeInput = (
        <Input
            id="routine-time"
            type="time"
            aria-label="Time"
            value={value.time ?? ''}
            onChange={(event) => set({ time: event.target.value || null })}
            className="w-32"
        />
    );

    return (
        <div className={cn('grid gap-2.5', FORM_INPUT_SIZE_CLASS)}>
            <span
                id="routine-frequency-label"
                className="text-[13px] font-semibold"
            >
                Schedule
            </span>
            <SegmentedControl
                aria-labelledby="routine-frequency-label"
                value={value.frequency}
                options={ROUTINE_FREQUENCY_OPTIONS}
                onChange={(frequency) => set({ frequency })}
            />

            {value.frequency === 'hourly' ? (
                <ScheduleLine>
                    <Label htmlFor="routine-interval">Every</Label>
                    <RoutineIntervalSelect
                        id="routine-interval"
                        value={value.interval}
                        onChange={(interval) => set({ interval })}
                    />
                    <span>
                        {value.interval === 1 ? 'hour' : 'hours'}, on the hour
                        from midnight
                    </span>
                </ScheduleLine>
            ) : null}

            {value.frequency === 'daily' ? (
                <ScheduleLine>
                    <span>Every day at</span>
                    {timeInput}
                </ScheduleLine>
            ) : null}

            {value.frequency === 'weekly' ? (
                <>
                    <RoutineWeekdayToggles
                        value={value.days ?? []}
                        onChange={(days) => set({ days })}
                    />
                    <ScheduleLine>
                        <span>at</span>
                        {timeInput}
                    </ScheduleLine>
                </>
            ) : null}

            {value.frequency === 'monthly' ? (
                <ScheduleLine>
                    <Label htmlFor="routine-day-of-month">On day</Label>
                    <Input
                        id="routine-day-of-month"
                        type="number"
                        min={1}
                        max={31}
                        value={value.day_of_month ?? ''}
                        onChange={(event) =>
                            set({
                                day_of_month: numberOrNull(event.target.value),
                            })
                        }
                        className="w-20"
                    />
                    <span>at</span>
                    {timeInput}
                </ScheduleLine>
            ) : null}

            <InputError
                message={firstError(errors, 'schedule', ['schedule.timezone'])}
            />
            {value.frequency === 'monthly' ? (
                <span className="text-[12.5px] text-muted-foreground">
                    A shorter month runs on its last day.
                </span>
            ) : null}
        </div>
    );
}

interface IScheduleLineProps {
    children: ReactNode;
}

function ScheduleLine({ children }: IScheduleLineProps) {
    return (
        <div className="flex flex-wrap items-center gap-2 text-sm">
            {children}
        </div>
    );
}
