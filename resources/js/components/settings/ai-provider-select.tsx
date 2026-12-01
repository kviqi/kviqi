import type { TAiProviderOption } from '@/components/dashboard/standup-types';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

export interface IAiProviderSelectProps {
    id: string;
    providers: TAiProviderOption[];
    value: string;
    onChange(value: string): void;
}

/** Picks the AI provider for the workspace. */
export function AiProviderSelect({
    id,
    providers,
    value,
    onChange,
}: IAiProviderSelectProps) {
    return (
        <Select value={value} onValueChange={onChange}>
            <SelectTrigger
                id={id}
                className="h-11 w-full rounded-lg sm:h-[38px]"
            >
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {providers.map((option) => (
                    <SelectItem key={option.value} value={option.value}>
                        {option.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
