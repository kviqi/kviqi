import { Head, setLayoutProps } from '@inertiajs/react';
import { StatusSetDetail } from '@/components/status-sets/status-set-detail';
import { StatusSetList } from '@/components/status-sets/status-set-list';
import type { TStatusSetData } from '@/components/status-sets/types';
import { usePageQuery } from '@/hooks/use-page-query';
import { cn } from '@/lib/utils';
import { index as statusSetsIndex } from '@/routes/status-sets';

interface IStatusSetsPageProps {
    statusSets: TStatusSetData[];
}

/**
 * Status sets: the list of sets beside the selected one. The selection is
 * kept in the URL as `?set=`; without it the first set shows. On phones only
 * one pane shows at a time, the list until a set is picked.
 */
export default function StatusSetsPage({ statusSets }: IStatusSetsPageProps) {
    const requestedKey = usePageQuery().get('set');
    const requestedSet =
        statusSets.find((statusSet) => statusSet.key === requestedKey) ?? null;
    const selectedSet = requestedSet ?? statusSets[0] ?? null;
    const isSetOpenOnPhones = requestedSet !== null;

    setLayoutProps({
        fullHeight: true,
        breadcrumbs: [{ title: 'Status sets', href: statusSetsIndex() }],
    });

    return (
        <>
            <Head title="Status sets" />
            <div className="grid min-h-0 flex-1 bg-background md:grid-cols-[18rem_minmax(0,1fr)] lg:grid-cols-[20rem_minmax(0,1fr)]">
                <aside
                    className={cn(
                        'min-h-0 flex-col border-border bg-muted/40 md:flex md:border-r',
                        isSetOpenOnPhones ? 'hidden' : 'flex',
                    )}
                >
                    <StatusSetList
                        statusSets={statusSets}
                        selectedKey={selectedSet?.key ?? null}
                    />
                </aside>
                <section
                    aria-label={selectedSet?.name ?? 'Status set'}
                    className={cn(
                        'min-h-0 min-w-0 md:flex',
                        isSetOpenOnPhones ? 'flex' : 'hidden',
                    )}
                >
                    {selectedSet ? (
                        <StatusSetDetail
                            key={selectedSet.key}
                            statusSet={selectedSet}
                        />
                    ) : (
                        <div className="flex flex-1 items-center justify-center p-6 text-center text-sm text-muted-foreground">
                            Create a status set to choose the steps your tasks
                            move through.
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}
