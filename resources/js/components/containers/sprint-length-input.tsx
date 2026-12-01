import { Input } from '@/components/ui/input';

export interface ISprintLengthInputProps {
    id: string;
    value: string;
    onChange(value: string): void;
}

/** A sprint's length in days, with "days" inside the field. */
export function SprintLengthInput({
    id,
    value,
    onChange,
}: ISprintLengthInputProps) {
    return (
        <div className="relative">
            <Input
                id={id}
                name="length_days"
                type="number"
                min={1}
                max={365}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                aria-describedby={`${id}-unit`}
                className="pr-14"
            />
            <span
                id={`${id}-unit`}
                className="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-[13.5px] text-muted-foreground"
            >
                days
            </span>
        </div>
    );
}
