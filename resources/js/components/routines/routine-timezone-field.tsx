import { useMemo } from 'react';
import { DialogFormField } from '@/components/dialog-form-field';
import { Input } from '@/components/ui/input';

export interface IRoutineTimezoneFieldProps {
    value: string;
    onChange(value: string): void;
    error?: string;
}

/** The time zone a routine's schedule is in, picked from the browser's list or typed. */
export function RoutineTimezoneField({
    value,
    onChange,
    error,
}: IRoutineTimezoneFieldProps) {
    const timeZones = useMemo(() => Intl.supportedValuesOf('timeZone'), []);

    return (
        <DialogFormField
            label="Time zone"
            htmlFor="routine-timezone"
            hint="Such as Europe/Copenhagen. It starts as yours."
            error={error}
        >
            <Input
                id="routine-timezone"
                list="routine-timezones"
                value={value}
                onChange={(event) => onChange(event.target.value)}
                autoComplete="off"
                spellCheck={false}
            />
            <datalist id="routine-timezones">
                {timeZones.map((timeZone) => (
                    <option key={timeZone} value={timeZone} />
                ))}
            </datalist>
        </DialogFormField>
    );
}
