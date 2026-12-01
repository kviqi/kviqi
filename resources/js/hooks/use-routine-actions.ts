import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import {
    destroy as destroyRoutine,
    pause as pauseRoutine,
    resume as resumeRoutine,
    run as runRoutine,
} from '@/routes/routines';

export type TRoutineActionName = 'pause' | 'resume' | 'run' | 'delete';

const ROUTES = {
    pause: pauseRoutine,
    resume: resumeRoutine,
    run: runRoutine,
} as const;

/** The props each page that shows routines reloads after a change to one. */
const RELOADED_PROPS: Record<string, string[]> = {
    'routines/index': ['routines', 'settings'],
    'routines/show': ['routine', 'history'],
    'agents/show': ['routines', 'routine_count'],
};

const DONE: Record<TRoutineActionName, string> = {
    pause: 'Routine paused',
    resume: 'Routine resumed',
    run: 'Started a run',
    delete: 'Routine deleted',
};

const FAILED: Record<TRoutineActionName, string> = {
    pause: 'Could not pause the routine',
    resume: 'Could not resume the routine',
    run: 'Could not start a run',
    delete: 'Could not delete the routine',
};

export interface IUseRoutineActionsReturn {
    /** The action in flight, if any. */
    pending: TRoutineActionName | null;
    act(action: TRoutineActionName, onSuccess?: () => void): void;
}

/**
 * Pauses, resumes, runs or deletes a routine, with a toast either way, then
 * reloads only the props the page shows routines with.
 */
export function useRoutineActions(
    routinePublicId: string,
): IUseRoutineActionsReturn {
    const [pending, setPending] = useState<TRoutineActionName | null>(null);
    const { component } = usePage();

    const act = (action: TRoutineActionName, onSuccess?: () => void): void => {
        const options = {
            preserveScroll: true,
            only: RELOADED_PROPS[component],
            onStart: () => setPending(action),
            onSuccess: () => {
                toast.success(DONE[action]);
                onSuccess?.();
            },
            onError: (errors: Record<string, string>) =>
                toast.error(errors.routine ?? FAILED[action]),
            onFinish: () => setPending(null),
        };

        if (action === 'delete') {
            router.delete(destroyRoutine.url(routinePublicId), options);

            return;
        }

        router.post(ROUTES[action].url(routinePublicId), {}, options);
    };

    return { pending, act };
}
