import { Check } from 'lucide-react';
import type { ReactNode } from 'react';
import type { TStatusData } from '@/components/containers/types';
import { StatusRing } from '@/components/status-sets/status-ring';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';

export interface ITaskStatusMenuRowsProps {
    statuses: TStatusData[];
    /** The current status, which gets a check; left out where there is none. */
    statusKey?: string;
    onSelect(status: TStatusData): void;
    /** Goes at the end of each row, such as how many tasks have it. */
    trailing?(status: TStatusData): ReactNode;
}

/** A status menu's choices: ring, name, and a check on the current one. */
export function TaskStatusMenuRows({
    statuses,
    statusKey,
    onSelect,
    trailing,
}: ITaskStatusMenuRowsProps) {
    return statuses.map((status) => (
        <DropdownMenuItem key={status.key} onSelect={() => onSelect(status)}>
            <StatusRing
                type={status.type}
                color={status.color}
                className="size-4"
            />
            <span className="flex-1 truncate">{status.name}</span>
            {status.key === statusKey ? (
                <Check className="h-4 w-4 text-muted-foreground" />
            ) : null}
            {trailing?.(status)}
        </DropdownMenuItem>
    ));
}
