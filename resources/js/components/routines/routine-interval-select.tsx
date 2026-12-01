import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { ROUTINE_HOURLY_INTERVALS } from '@/lib/routines';

export interface IRoutineIntervalSelectProps {
    id: string;
    /** Every how many hours, or null while none is picked. */
    value: number | null;
    onChange(value: number): void;
}

/** The hours an hourly routine runs every: only those that divide a day. */
export function RoutineIntervalSelect({
    id,
    value,
    onChange,
}: IRoutineIntervalSelectProps) {
    return (
        <Select
            value={value === null ? '' : String(value)}
            onValueChange={(interval) => onChange(Number(interval))}
        >
            <SelectTrigger id={id} className="w-20">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {ROUTINE_HOURLY_INTERVALS.map((hours) => (
                    <SelectItem key={hours} value={String(hours)}>
                        {hours}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
