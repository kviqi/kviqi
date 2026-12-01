import { router, usePage } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import type { IRoutineFormOptions } from '@/lib/routines';

/** The page props the routine form reads; the routines pages send all but `templates` on a routine's own page. */
interface IRoutineFormPageProps extends Pick<
    IRoutineFormOptions,
    'agents' | 'containers' | 'conversations' | 'templates'
> {
    settings: App.Actions.Routine.Data.RoutineSettingsData;
}

/** The optional props the routine form picks from. */
const FORM_OPTION_PROPS = ['agents', 'containers', 'conversations'];

/**
 * What the routine form picks from. The routines pages leave these props out
 * until the sheet opens, then load them once with a partial reload; null
 * until they are there.
 */
export function useRoutineFormOptions(
    isOpen: boolean,
): IRoutineFormOptions | null {
    const { props } = usePage<Partial<IRoutineFormPageProps>>();
    const { agents, containers, conversations } = props;
    const isLoaded =
        agents !== undefined &&
        containers !== undefined &&
        conversations !== undefined;
    const isLoading = useRef(false);

    useEffect(() => {
        if (!isOpen || isLoaded || isLoading.current) {
            return;
        }

        isLoading.current = true;
        router.reload({
            only: FORM_OPTION_PROPS,
            onFinish: () => {
                isLoading.current = false;
            },
        });
    }, [isOpen, isLoaded]);

    return isLoaded
        ? {
              agents,
              containers,
              conversations,
              templates: props.templates ?? [],
              emailAvailable: props.settings?.email_available ?? false,
              ownEmail: props.auth?.user?.email ?? null,
          }
        : null;
}
