import { Link } from '@inertiajs/react';
import { Pause, Pencil, Play, Zap } from 'lucide-react';
import { RoutineMoreMenu } from '@/components/routines/routine-more-menu';
import { RoutineStatusPill } from '@/components/routines/routine-status-pill';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { UserAvatar } from '@/components/user-avatar';
import { useRoutineActions } from '@/hooks/use-routine-actions';
import { canPauseRoutine, canResumeRoutine } from '@/lib/routines';
import { show as showAgent } from '@/routes/agents';

type TRoutineData = App.Actions.Routine.Data.RoutineData;

export interface IRoutinePageHeaderProps {
    routine: TRoutineData;
    onEdit(): void;
    onDelete(): void;
}

/** The top of a routine's page: its name, state, agent and schedule, and what you can do with it. */
export function RoutinePageHeader({
    routine,
    onEdit,
    onDelete,
}: IRoutinePageHeaderProps) {
    const { pending, act } = useRoutineActions(routine.public_id);
    const canPause = canPauseRoutine(routine);
    const canResume = canResumeRoutine(routine);
    const buttonClass = 'h-11 md:h-9';

    return (
        <header className="flex flex-wrap items-center gap-x-4.5 gap-y-3">
            <div className="min-w-0 flex-1 basis-64">
                <div className="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                    <h1 className="truncate text-2xl font-bold">
                        {routine.name}
                    </h1>
                    <RoutineStatusPill status={routine.status} />
                </div>
                <p className="mt-1 flex flex-wrap items-center gap-x-1.5 text-sm text-muted-foreground">
                    <UserAvatar
                        user={routine.agent}
                        className="size-5 rounded-[5px] text-xs"
                    />
                    {routine.agent.is_deleted ? (
                        <span>{routine.agent.name} (deleted)</span>
                    ) : (
                        <Link
                            href={showAgent(routine.agent.public_id)}
                            className="font-medium text-foreground hover:underline"
                        >
                            {routine.agent.name}
                        </Link>
                    )}
                    <span>
                        · {routine.schedule_description}
                        {routine.is_own || !routine.owner_name
                            ? ''
                            : ` · for ${routine.owner_name}`}
                    </span>
                </p>
            </div>
            <div className="flex flex-wrap items-center gap-2">
                {routine.can_edit ? (
                    <Button
                        type="button"
                        onClick={() => act('run')}
                        disabled={
                            pending !== null || routine.status === 'pending'
                        }
                        className={buttonClass}
                    >
                        {pending === 'run' ? <Spinner /> : <Zap aria-hidden />}
                        Run now
                    </Button>
                ) : null}
                {canPause || canResume ? (
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => act(canPause ? 'pause' : 'resume')}
                        disabled={pending !== null}
                        className={buttonClass}
                    >
                        {pending === 'pause' || pending === 'resume' ? (
                            <Spinner />
                        ) : canPause ? (
                            <Pause aria-hidden />
                        ) : (
                            <Play aria-hidden />
                        )}
                        {canPause ? 'Pause' : 'Resume'}
                    </Button>
                ) : null}
                {routine.can_edit ? (
                    <Button
                        type="button"
                        variant="outline"
                        onClick={onEdit}
                        className={buttonClass}
                    >
                        <Pencil aria-hidden />
                        Edit
                    </Button>
                ) : null}
                {routine.can_manage ? (
                    <RoutineMoreMenu
                        routineName={routine.name}
                        onDelete={onDelete}
                    />
                ) : null}
            </div>
        </header>
    );
}
