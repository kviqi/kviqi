import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { SwitchTrack } from '@/components/ui/switch-track';
import { update as updateRoutineSettings } from '@/routes/routine-settings';

export interface IRoutinesEnabledSwitchProps {
    enabled: boolean;
    /** Only stack admins turn routines on or off. */
    canChange: boolean;
    labelledBy: string;
}

/** Turns routines on or off for the stack as you flip it. */
export function RoutinesEnabledSwitch({
    enabled,
    canChange,
    labelledBy,
}: IRoutinesEnabledSwitchProps) {
    const [isSaving, setIsSaving] = useState(false);

    const toggle = (): void => {
        router.put(
            updateRoutineSettings.url(),
            { enabled: !enabled },
            {
                preserveScroll: true,
                onStart: () => setIsSaving(true),
                onSuccess: () =>
                    toast.success(
                        enabled ? 'Routines turned off' : 'Routines turned on',
                    ),
                onError: () => toast.error('Could not change the setting'),
                onFinish: () => setIsSaving(false),
            },
        );
    };

    return (
        <button
            type="button"
            role="switch"
            aria-checked={enabled}
            aria-labelledby={labelledBy}
            disabled={!canChange || isSaving}
            onClick={toggle}
            className="flex min-h-11 items-center gap-2.5 rounded-[7px] px-2 text-sm text-foreground/80 transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:pointer-events-none disabled:opacity-60 sm:min-h-9"
        >
            <SwitchTrack checked={enabled} />
            {enabled ? 'On' : 'Off'}
        </button>
    );
}
