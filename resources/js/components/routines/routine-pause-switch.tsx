import { SwitchTrack } from '@/components/ui/switch-track';
import { useRoutineActions } from '@/hooks/use-routine-actions';
import { canPauseRoutine, canResumeRoutine } from '@/lib/routines';
import { cn } from '@/lib/utils';

type TRoutineData = App.Actions.Routine.Data.RoutineData;

export interface IRoutinePauseSwitchProps {
    routine: TRoutineData;
    className?: string;
}

/**
 * On while a routine runs on its schedule. Its owner turns it on again; its
 * owner or a stack admin turns it off.
 */
export function RoutinePauseSwitch({
    routine,
    className,
}: IRoutinePauseSwitchProps) {
    const { pending, act } = useRoutineActions(routine.public_id);
    const isActive = routine.status === 'active';
    const canToggle = isActive
        ? canPauseRoutine(routine)
        : canResumeRoutine(routine);

    return (
        <button
            type="button"
            role="switch"
            aria-checked={isActive}
            aria-label={`${routine.name} runs on its schedule`}
            disabled={!canToggle || pending !== null}
            onClick={() => act(isActive ? 'pause' : 'resume')}
            className={cn(
                'inline-flex min-h-11 min-w-11 items-center justify-center rounded-[7px] transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50 md:min-h-8 md:min-w-8',
                className,
            )}
        >
            <SwitchTrack checked={isActive} />
        </button>
    );
}
