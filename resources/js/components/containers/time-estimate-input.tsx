import { useState } from 'react';
import { Input } from '@/components/ui/input';
import {
    formatTimeEstimateFormValue,
    parseTimeEstimateInput,
} from '@/lib/time-estimate';

export interface ITimeEstimateInputProps {
    value: string;
    onChange(value: string): void;
    className?: string;
    placeholder?: string;
}

export function TimeEstimateInput({
    value,
    onChange,
    className,
    placeholder = 'e.g. 4 days, 1 week, 6h',
}: ITimeEstimateInputProps) {
    const [error, setError] = useState<string | null>(null);

    const handleBlur = (): void => {
        if (value.trim() === '') {
            setError(null);

            return;
        }

        const parsed = parseTimeEstimateInput(value);

        if (!parsed.success) {
            setError(parsed.error);

            return;
        }

        setError(null);
        const normalized = formatTimeEstimateFormValue(parsed.minutes);

        if (normalized !== value) {
            onChange(normalized);
        }
    };

    return (
        <div className="w-full">
            <Input
                type="text"
                inputMode="decimal"
                value={value}
                placeholder={placeholder}
                onChange={(event) => {
                    setError(null);
                    onChange(event.target.value);
                }}
                onBlur={handleBlur}
                className={className}
                aria-invalid={error !== null}
            />
            {error !== null ? (
                <p className="px-3 pt-1 text-[11px] text-destructive">
                    {error}
                </p>
            ) : null}
        </div>
    );
}
