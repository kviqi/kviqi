import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { ROUTINE_WEEKDAYS } from '@/lib/routines';

export interface IRoutineWeekdayTogglesProps {
    /** ISO weekdays, 1 = Monday. */
    value: number[];
    onChange(value: number[]): void;
}

/** The days a weekly routine runs on, Monday first; any number of them. */
export function RoutineWeekdayToggles({
    value,
    onChange,
}: IRoutineWeekdayTogglesProps) {
    return (
        <ToggleGroup
            type="multiple"
            aria-label="Days"
            value={value.map(String)}
            onValueChange={(next) =>
                onChange(
                    next.map(Number).sort((first, second) => first - second),
                )
            }
            className="flex-wrap gap-1"
        >
            {ROUTINE_WEEKDAYS.map(({ day, short, long }) => (
                <ToggleGroupItem
                    key={day}
                    value={String(day)}
                    aria-label={long}
                    className="min-h-11 min-w-11 rounded-[7px] border border-border px-2 text-[13px] font-medium text-muted-foreground first:rounded-[7px] last:rounded-[7px] hover:text-foreground data-[state=on]:border-primary data-[state=on]:bg-primary data-[state=on]:text-primary-foreground sm:min-h-[34px]"
                >
                    {short}
                </ToggleGroupItem>
            ))}
        </ToggleGroup>
    );
}
