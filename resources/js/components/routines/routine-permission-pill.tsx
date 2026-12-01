import { StatusPill } from '@/components/status-sets/status-pill';
import { ROUTINE_DO_IT_COLOR, ROUTINE_PERMISSION_LABELS } from '@/lib/routines';

export interface IRoutinePermissionPillProps {
    /** What it is about, such as "Comment". */
    label: string;
    permission: App.Enums.RoutinePermission;
}

/** "Comment: Ask first", with Do it marked in the warning colour as well as in words. */
export function RoutinePermissionPill({
    label,
    permission,
}: IRoutinePermissionPillProps) {
    return (
        <StatusPill
            name={`${label}: ${ROUTINE_PERMISSION_LABELS[permission]}`}
            color={
                permission === 'do_it'
                    ? ROUTINE_DO_IT_COLOR
                    : 'var(--muted-foreground)'
            }
        />
    );
}
