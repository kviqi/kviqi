import { Head, router, setLayoutProps } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { RoutineFormSheet } from '@/components/routines/routine-form-sheet';
import { RoutineList } from '@/components/routines/routine-list';
import { RoutineTemplateCards } from '@/components/routines/routine-template-cards';
import { RoutinesEmptyState } from '@/components/routines/routines-empty-state';
import { RoutinesOffNotice } from '@/components/routines/routines-off-notice';
import { SegmentedControl } from '@/components/segmented-control';
import { Button } from '@/components/ui/button';
import { usePageQuery } from '@/hooks/use-page-query';
import { useRoutineSheet } from '@/hooks/use-routine-sheet';
import { index as routinesIndex } from '@/routes/routines';

type TRoutineData = App.Actions.Routine.Data.RoutineData;

export interface IRoutinesPageProps {
    routines: TRoutineData[];
    settings: App.Actions.Routine.Data.RoutineSettingsData;
    templates: App.Actions.Routine.Data.RoutineTemplateData[];
}

type TListScope = 'mine' | 'all';

const SCOPE_OPTIONS: { value: TListScope; label: string }[] = [
    { value: 'mine', label: 'Yours' },
    { value: 'all', label: 'Everyone’s' },
];

/** Routines: jobs agents do by themselves on a schedule. */
export default function Routines({
    routines,
    settings,
    templates,
}: IRoutinesPageProps) {
    const sheet = useRoutineSheet();
    const query = usePageQuery();
    const showsAll = settings.can_change && query.has('all');
    const blocked = settings.enabled
        ? null
        : 'Routines are off for this workspace.';
    const onCreate = blocked === null ? () => sheet.open('new') : undefined;

    setLayoutProps({
        breadcrumbs: [{ title: 'Routines', href: routinesIndex() }],
    });

    const changeScope = (scope: TListScope): void =>
        router.get(
            routinesIndex({ query: scope === 'all' ? { all: 1 } : {} }),
            {},
            { preserveScroll: true, preserveState: true, only: ['routines'] },
        );

    return (
        <>
            <Head title="Routines" />

            <div className="min-h-full space-y-5 bg-background px-4 py-5 md:px-8 md:py-6.5">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div className="min-w-0">
                        <h1 className="text-2xl font-bold text-foreground">
                            Routines
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Jobs agents do by themselves on a schedule, as you.
                        </p>
                    </div>
                    <div className="flex shrink-0 flex-wrap items-center gap-2">
                        {settings.can_change ? (
                            <SegmentedControl
                                aria-label="Whose routines"
                                value={showsAll ? 'all' : 'mine'}
                                options={SCOPE_OPTIONS}
                                onChange={changeScope}
                            />
                        ) : null}
                        {routines.length > 0 ? (
                            <Button
                                type="button"
                                onClick={onCreate}
                                disabled={!onCreate}
                                className="h-11 md:h-9"
                            >
                                <Plus aria-hidden />
                                New routine
                            </Button>
                        ) : null}
                    </div>
                </div>

                {settings.enabled ? null : (
                    <RoutinesOffNotice canChange={settings.can_change} />
                )}

                {routines.length > 0 ? (
                    <>
                        <section className="rounded-xl border border-border bg-card px-2 py-3 text-card-foreground">
                            <RoutineList
                                routines={routines}
                                showsOwner={showsAll}
                                aria-label={
                                    showsAll
                                        ? 'Everyone’s routines'
                                        : 'Your routines'
                                }
                            />
                        </section>

                        {!showsAll && templates.length > 0 ? (
                            <section className="space-y-3 pt-2">
                                <div>
                                    <h2 className="text-sm font-semibold text-foreground">
                                        Templates
                                    </h2>
                                    <p className="text-[13px] text-muted-foreground">
                                        Start a new routine from an example —
                                        you can adjust the schedule, permissions
                                        and where it delivers.
                                    </p>
                                </div>
                                <RoutineTemplateCards
                                    templates={templates}
                                    onPick={
                                        blocked === null
                                            ? (template) =>
                                                  sheet.open(
                                                      'new',
                                                      template.key,
                                                  )
                                            : undefined
                                    }
                                />
                            </section>
                        ) : null}
                    </>
                ) : (
                    <RoutinesEmptyState
                        onCreate={onCreate}
                        blockedReason={blocked}
                        templates={templates}
                        onPickTemplate={
                            blocked === null
                                ? (template) => sheet.open('new', template.key)
                                : undefined
                        }
                    />
                )}
            </div>

            <RoutineFormSheet
                open={sheet.mode === 'new' && blocked === null}
                onOpenChange={sheet.onOpenChange}
                routine={null}
                initialAgentPublicId={sheet.agentPublicId}
                initialTemplateKey={sheet.templateKey}
            />
        </>
    );
}
