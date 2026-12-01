import { Link } from '@inertiajs/react';
import { StandupNoteList } from '@/components/dashboard/standup-note-list';
import type { TStandupDashboard } from '@/components/dashboard/standup-types';
import { Skeleton } from '@/components/ui/skeleton';
import { edit as editAiSettings } from '@/routes/ai-settings';

export interface IStandupCardBodyProps {
    standup: TStandupDashboard;
    isGenerating: boolean;
}

interface IStandupSetupNoteProps {
    problem: string;
    fix: string;
    askAdmin: string;
    canManageSettings: boolean;
}

function StandupSetupNote({
    problem,
    fix,
    askAdmin,
    canManageSettings,
}: IStandupSetupNoteProps) {
    return (
        <p className="text-[13.5px] text-muted-foreground">
            {problem}{' '}
            {canManageSettings ? (
                <>
                    <Link
                        href={editAiSettings()}
                        className="font-medium text-primary underline-offset-4 hover:underline"
                    >
                        {fix}
                    </Link>
                    .
                </>
            ) : (
                askAdmin
            )}
        </p>
    );
}

/** The standup's notes, or why it cannot run yet. */
export function StandupCardBody({
    standup,
    isGenerating,
}: IStandupCardBodyProps) {
    if (!standup.enabled) {
        return (
            <StandupSetupNote
                problem="Standup is turned off for this workspace."
                fix="Turn it on in stack settings"
                askAdmin="Ask a stack admin to turn it on."
                canManageSettings={standup.can_manage_settings}
            />
        );
    }

    if (!standup.has_api_key) {
        return (
            <StandupSetupNote
                problem="Standup needs a provider API key."
                fix="Add a key in stack settings"
                askAdmin="Ask a stack admin to add one."
                canManageSettings={standup.can_manage_settings}
            />
        );
    }

    return (
        <>
            {isGenerating ? (
                <div className="mb-3 space-y-2" aria-live="polite">
                    <p className="text-[13px] text-muted-foreground">
                        Writing your standup…
                    </p>
                    <Skeleton className="h-4 w-5/6" />
                    <Skeleton className="h-4 w-2/3" />
                    <Skeleton className="h-4 w-3/4" />
                </div>
            ) : null}
            <StandupNoteList notes={standup.notes} />
        </>
    );
}
