import { Textarea } from '@/components/ui/textarea';

export interface IRoutineAddressInputProps {
    id?: string;
    /** Names the input when no label is tied to it. */
    'aria-label'?: string;
    /** The addresses as typed, separated by commas. */
    value: string;
    onChange(value: string): void;
    placeholder: string;
}

/** A short box for email addresses (or `@domain`s), typed and separated by commas. */
export function RoutineAddressInput({
    onChange,
    ...inputProps
}: IRoutineAddressInputProps) {
    return (
        <Textarea
            {...inputProps}
            onChange={(event) => onChange(event.target.value)}
            rows={2}
            autoComplete="off"
            spellCheck={false}
            className="rounded-lg font-mono text-[13px]"
        />
    );
}
