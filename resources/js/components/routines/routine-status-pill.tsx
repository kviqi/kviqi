import { StatusPill } from '@/components/status-sets/status-pill';
import { ROUTINE_STATUS_COLORS, ROUTINE_STATUS_LABELS } from '@/lib/routines';

export interface IRoutineStatusPillProps {
    status: App.Enums.RoutineStatus;
    className?: string;
}

/** A routine's state as a pill: Active, Paused or Waiting for approval. */
export function RoutineStatusPill({
    status,
    className,
}: IRoutineStatusPillProps) {
    return (
        <StatusPill
            name={ROUTINE_STATUS_LABELS[status]}
            color={ROUTINE_STATUS_COLORS[status]}
            className={className}
        />
    );
}
