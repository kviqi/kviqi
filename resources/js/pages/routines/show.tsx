import { Head, setLayoutProps } from '@inertiajs/react';
import { CircleAlert } from 'lucide-react';
import { useState } from 'react';
import { AgentInstructionsCard } from '@/components/agents/agent-instructions-card';
import { DeleteRoutineDialog } from '@/components/routines/delete-routine-dialog';
import { RoutineChangesCard } from '@/components/routines/routine-changes-card';
import { RoutineDetailsCard } from '@/components/routines/routine-details-card';
import { RoutineFormSheet } from '@/components/routines/routine-form-sheet';
import { RoutineHistoryCard } from '@/components/routines/routine-history-card';
import { RoutinePageHeader } from '@/components/routines/routine-page-header';
import { RoutinesOffNotice } from '@/components/routines/routines-off-notice';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { useRoutineSheet } from '@/hooks/use-routine-sheet';
import { index as routinesIndex, show as showRoutine } from '@/routes/routines';

export interface IRoutineShowPageProps {
    routine: App.Actions.Routine.Data.RoutineDetailsData;
    history: App.Actions.Routine.Data.RoutineRunPageData;
    settings: App.Actions.Routine.Data.RoutineSettingsData;
}

/** One routine's page: what it does, its runs and its changes. */
export default function RoutineShow({
    routine: details,
    history,
    settings,
}: IRoutineShowPageProps) {
    const { routine, changes } = details;
    const sheet = useRoutineSheet();
    const [isDeleteOpen, setIsDeleteOpen] = useState(false);
    const onEdit = routine.can_edit ? () => sheet.open('edit') : undefined;

    setLayoutProps({
        breadcrumbs: [
            { title: 'Routines', href: routinesIndex() },
            { title: routine.name, href: showRoutine(routine.public_id) },
        ],
    });

    return (
        <>
            <Head title={routine.name} />

            <div className="min-h-full space-y-5 bg-background px-4 py-5 md:px-8 md:py-6.5">
                <RoutinePageHeader
                    routine={routine}
                    onEdit={() => sheet.open('edit')}
                    onDelete={() => setIsDeleteOpen(true)}
                />

                {settings.enabled ? null : (
                    <RoutinesOffNotice canChange={settings.can_change} />
                )}

                {routine.status === 'paused' && routine.paused_reason ? (
                    <Alert>
                        <CircleAlert aria-hidden />
                        <AlertTitle>Paused</AlertTitle>
                        <AlertDescription>
                            {routine.paused_reason}
                        </AlertDescription>
                    </Alert>
                ) : null}

                <div className="grid gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
                    <div className="flex min-w-0 flex-col gap-4">
                        <RoutineHistoryCard
                            routine={routine}
                            history={history}
                        />
                    </div>
                    <div className="flex min-w-0 flex-col gap-4">
                        <RoutineDetailsCard routine={routine} />
                        <AgentInstructionsCard
                            instructions={routine.instructions}
                            onEdit={onEdit}
                        />
                        <RoutineChangesCard changes={changes} />
                    </div>
                </div>
            </div>

            {routine.can_edit ? (
                <RoutineFormSheet
                    open={sheet.mode === 'edit'}
                    onOpenChange={sheet.onOpenChange}
                    routine={routine}
                />
            ) : null}
            {routine.can_manage ? (
                <DeleteRoutineDialog
                    routine={routine}
                    open={isDeleteOpen}
                    onOpenChange={setIsDeleteOpen}
                />
            ) : null}
        </>
    );
}
