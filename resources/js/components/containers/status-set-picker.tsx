import type { CSSProperties } from 'react';
import type { TNavigationStatusSetData } from '@/components/containers/types';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
} from '@/components/ui/select';

type TStatusSwatch = App.Actions.Navigation.Data.NavigationStatusData;

export interface IStatusSetPickerProps {
    id: string;
    statusSets: TNavigationStatusSetData[];
    value: string;
    onChange(value: string): void;
    disabled?: boolean;
}

interface IColorStripProps {
    statuses: TStatusSwatch[];
}

function ColorStrip({ statuses }: IColorStripProps) {
    return (
        <span
            aria-hidden
            className="flex h-1.5 gap-0.5 overflow-hidden rounded-full bg-muted"
        >
            {statuses.map((status) => (
                <span
                    key={status.key}
                    className="flex-1 bg-(--status)"
                    style={
                        {
                            '--status':
                                status.color ?? 'var(--muted-foreground)',
                        } as CSSProperties
                    }
                />
            ))}
        </span>
    );
}

function statusCountLabel(statuses: TStatusSwatch[]): string {
    return statuses.length === 1 ? '1 status' : `${statuses.length} statuses`;
}

/** Picks a status set, showing its name, how many statuses and their colors. */
export function StatusSetPicker({
    id,
    statusSets,
    value,
    onChange,
    disabled = false,
}: IStatusSetPickerProps) {
    const selected = statusSets.find((statusSet) => statusSet.key === value);
    const count = selected ? statusCountLabel(selected.statuses) : null;

    return (
        <Select value={value} onValueChange={onChange} disabled={disabled}>
            <SelectTrigger
                id={id}
                className="h-auto min-h-11 w-full rounded-lg py-2 text-left sm:min-h-[38px]"
            >
                <span className="grid min-w-0 flex-1 gap-[7px]">
                    <span className="flex min-w-0 items-center gap-2">
                        <span className="truncate font-semibold">
                            {selected?.name ?? 'Pick a status set'}
                        </span>
                        {count ? (
                            <span className="shrink-0 text-[13px] text-muted-foreground">
                                · {count}
                            </span>
                        ) : null}
                    </span>
                    {selected?.statuses.length ? (
                        <ColorStrip statuses={selected.statuses} />
                    ) : null}
                </span>
            </SelectTrigger>
            <SelectContent>
                {statusSets.map((statusSet) => (
                    <SelectItem
                        key={statusSet.key}
                        value={statusSet.key}
                        className="py-2"
                    >
                        <span className="grid min-w-40 flex-1 gap-1.5">
                            {statusSet.name}
                            {statusSet.statuses.length ? (
                                <ColorStrip statuses={statusSet.statuses} />
                            ) : null}
                        </span>
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
