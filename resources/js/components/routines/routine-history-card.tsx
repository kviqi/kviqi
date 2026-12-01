import { router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { PageCard } from '@/components/page-card';
import { RoutineHistoryRow } from '@/components/routines/routine-history-row';
import { Button } from '@/components/ui/button';
import { useNow } from '@/hooks/use-now';
import { show as showRoutine } from '@/routes/routines';

type TRoutineData = App.Actions.Routine.Data.RoutineData;
type TRoutineRunPageData = App.Actions.Routine.Data.RoutineRunPageData;

export interface IRoutineHistoryCardProps {
    routine: TRoutineData;
    history: TRoutineRunPageData;
}

/** "History": a page of the routine's runs and missed times, newest first. */
export function RoutineHistoryCard({
    routine,
    history,
}: IRoutineHistoryCardProps) {
    const now = useNow();
    const hasPages = history.page > 1 || history.has_more;

    const goToPage = (page: number): void =>
        router.get(
            showRoutine(routine.public_id, {
                query: page > 1 ? { page } : {},
            }),
            {},
            { preserveScroll: true, preserveState: true, only: ['history'] },
        );

    return (
        <PageCard
            title="History"
            note="Its runs, newest first"
            className="px-2 pt-4 pb-2"
            headerClassName="px-2.5 pb-1.5"
        >
            {history.runs.length === 0 ? (
                <p className="px-2.5 py-3 text-sm text-muted-foreground">
                    {history.page > 1
                        ? 'Nothing more.'
                        : `No runs yet. It runs on its schedule while ${routine.agent.name}’s machine is on, or now with Run now.`}
                </p>
            ) : (
                <ul aria-label="History">
                    {history.runs.map((entry) => (
                        <RoutineHistoryRow
                            key={`${entry.kind}-${entry.run_public_id ?? entry.at}`}
                            entry={entry}
                            routine={routine}
                            now={now}
                        />
                    ))}
                </ul>
            )}
            {hasPages ? (
                <div className="flex items-center justify-between gap-2 px-2.5 pt-2">
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="min-h-11 md:min-h-8"
                        disabled={history.page <= 1}
                        onClick={() => goToPage(history.page - 1)}
                    >
                        <ChevronLeft aria-hidden />
                        Newer
                    </Button>
                    <span className="text-[13px] text-muted-foreground">
                        Page {history.page}
                    </span>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="min-h-11 md:min-h-8"
                        disabled={!history.has_more}
                        onClick={() => goToPage(history.page + 1)}
                    >
                        Older
                        <ChevronRight aria-hidden />
                    </Button>
                </div>
            ) : null}
        </PageCard>
    );
}
