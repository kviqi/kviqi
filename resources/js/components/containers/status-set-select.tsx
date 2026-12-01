import type { TStatusSetOption } from '@/components/containers/types';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

export interface IStatusSetSelectProps {
    statusSets: TStatusSetOption[];
    value: string;
    onChange(value: string): void;
    disabled?: boolean;
}

export function StatusSetSelect({
    statusSets,
    value,
    onChange,
    disabled = false,
}: IStatusSetSelectProps) {
    return (
        <Select value={value} onValueChange={onChange} disabled={disabled}>
            <SelectTrigger className="w-full">
                <SelectValue placeholder="Select a status set" />
            </SelectTrigger>
            <SelectContent>
                {statusSets.map((statusSet) => (
                    <SelectItem key={statusSet.key} value={statusSet.key}>
                        {statusSet.name}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
