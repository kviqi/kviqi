import { useId, useState } from 'react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import type { IQuickChoice } from '@/lib/todo-quick-dates';
import { cn } from '@/lib/utils';

export interface IQuickChoiceFieldProps {
    label: string;
    /** The form field it fills. */
    name: string;
    defaultValue: string;
    /** The one-click choices; none until the browser knows today. */
    choices: IQuickChoice[];
    /** The input for any other value, such as `date`. */
    pickType: 'date' | 'datetime-local';
    pickLabel: string;
    error?: string;
}

/**
 * A todo date picked in one click from a few choices, or any other one in a
 * picker. A value none of the choices has opens the picker.
 */
export function QuickChoiceField({
    label,
    name,
    defaultValue,
    choices,
    pickType,
    pickLabel,
    error,
}: IQuickChoiceFieldProps) {
    const labelId = useId();
    const pickId = useId();
    const [value, setValue] = useState(defaultValue);
    const [isPicking, setIsPicking] = useState(false);
    const isOtherValue = !choices.some((choice) => choice.value === value);
    const showsPicker = isPicking || (isOtherValue && choices.length > 0);

    const chipClass = (isOn: boolean): string =>
        cn(
            'min-h-11 rounded-full border px-3 text-[13px] transition-colors focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none md:min-h-8',
            isOn
                ? 'border-primary bg-primary/10 font-semibold text-primary'
                : 'border-input bg-background hover:bg-muted',
        );

    return (
        <div
            className="flex flex-col gap-2"
            role="group"
            aria-labelledby={labelId}
        >
            <span id={labelId} className="text-[13px] font-semibold">
                {label}
            </span>
            <input type="hidden" name={name} value={value} />
            <div className="flex flex-wrap gap-1.5">
                {choices.map((choice) => (
                    <button
                        key={choice.label}
                        type="button"
                        aria-pressed={!showsPicker && value === choice.value}
                        onClick={() => {
                            setIsPicking(false);
                            setValue(choice.value);
                        }}
                        className={chipClass(
                            !showsPicker && value === choice.value,
                        )}
                    >
                        {choice.label}
                    </button>
                ))}
                <button
                    type="button"
                    aria-pressed={showsPicker}
                    onClick={() => setIsPicking(true)}
                    className={chipClass(showsPicker)}
                >
                    {pickLabel}
                </button>
            </div>
            {showsPicker ? (
                <Input
                    id={pickId}
                    type={pickType}
                    aria-label={label}
                    value={value}
                    onChange={(event) => setValue(event.target.value)}
                    className="h-10"
                />
            ) : null}
            <InputError message={error} />
        </div>
    );
}
