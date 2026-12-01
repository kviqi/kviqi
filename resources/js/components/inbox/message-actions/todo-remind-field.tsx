import { useId } from 'react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { REMIND_PRESETS } from '@/lib/message-reminders';
import type { TTodoRemindChoice } from '@/lib/message-reminders';

export interface ITodoRemindFieldProps {
    choice: TTodoRemindChoice;
    onChoiceChange(choice: TTodoRemindChoice): void;
    /** The picked date and time, as a `datetime-local` value. */
    customValue: string;
    onCustomValueChange(value: string): void;
    error?: string;
}

/**
 * "Remind me": none, a set time, or a date and time you pick.
 */
export function TodoRemindField({
    choice,
    onChoiceChange,
    customValue,
    onCustomValueChange,
    error,
}: ITodoRemindFieldProps) {
    const selectId = useId();
    const customId = useId();

    return (
        <div className="grid gap-2">
            <Label htmlFor={selectId}>Remind me</Label>
            <Select
                value={choice}
                onValueChange={(value) =>
                    onChoiceChange(value as TTodoRemindChoice)
                }
            >
                <SelectTrigger id={selectId} className="w-full">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="none">No reminder</SelectItem>
                    {REMIND_PRESETS.map(({ preset, longLabel }) => (
                        <SelectItem key={preset} value={preset}>
                            {longLabel}
                        </SelectItem>
                    ))}
                    <SelectItem value="custom">Pick a date and time</SelectItem>
                </SelectContent>
            </Select>
            {choice === 'custom' ? (
                <>
                    <Label htmlFor={customId} className="sr-only">
                        Date and time
                    </Label>
                    <Input
                        id={customId}
                        type="datetime-local"
                        required
                        value={customValue}
                        onChange={(event) =>
                            onCustomValueChange(event.target.value)
                        }
                        aria-invalid={error ? true : undefined}
                    />
                </>
            ) : null}
            <InputError message={error} />
        </div>
    );
}
