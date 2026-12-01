import { Check } from 'lucide-react';
import type { TStatusData } from '@/components/containers/types';
import { StatusRing } from '@/components/status-sets/status-ring';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';

export interface ITaskStatusMenuRowsProps {
    statuses: TStatusData[];
    /** The current status, which gets a check. */
    statusKey: string;
    onSelect(status: TStatusData): void;
}

/** A status menu's choices: ring, name, and a check on the current one. */
export function TaskStatusMenuRows({
    statuses,
    statusKey,
    onSelect,
}: ITaskStatusMenuRowsProps) {
    return statuses.map((status) => (
        <DropdownMenuItem key={status.key} onSelect={() => onSelect(status)}>
            <StatusRing
                type={status.type}
                color={status.color}
                className="size-4"
            />
            <span className="flex-1">{status.name}</span>
            {status.key === statusKey ? (
                <Check className="h-4 w-4 text-muted-foreground" />
            ) : null}
        </DropdownMenuItem>
    ));
}
