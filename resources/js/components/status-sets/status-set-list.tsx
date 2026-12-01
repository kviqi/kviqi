import { Plus } from 'lucide-react';
import { useState } from 'react';
import { CreateStatusSetDialog } from '@/components/status-sets/create-status-set-dialog';
import { StatusSetCard } from '@/components/status-sets/status-set-card';
import type { TStatusSetData } from '@/components/status-sets/types';
import { Button } from '@/components/ui/button';

export interface IStatusSetListProps {
    statusSets: TStatusSetData[];
    selectedKey: string | null;
}

/** The left pane: the page title, a "+" for a new set, and a card per set. */
export function StatusSetList({
    statusSets,
    selectedKey,
}: IStatusSetListProps) {
    const [isCreateOpen, setIsCreateOpen] = useState(false);

    return (
        <div className="flex min-h-0 flex-1 flex-col overflow-y-auto">
            <div className="flex items-center justify-between gap-3 px-4 pt-[18px] pb-3 md:pr-4 md:pl-5">
                <div>
                    <h1 className="text-xl font-bold text-foreground">
                        Status sets
                    </h1>
                    <p className="mt-0.5 text-[13px] text-muted-foreground">
                        The steps a task moves through
                    </p>
                </div>
                <Button
                    type="button"
                    size="icon"
                    aria-label="New status set"
                    className="size-11 rounded-lg md:size-[34px]"
                    onClick={() => setIsCreateOpen(true)}
                >
                    <Plus className="size-4" aria-hidden />
                </Button>
            </div>

            {statusSets.length > 0 ? (
                <nav
                    aria-label="Status sets"
                    className="flex flex-col gap-2 px-3.5 pb-4"
                >
                    {statusSets.map((statusSet) => (
                        <StatusSetCard
                            key={statusSet.key}
                            statusSet={statusSet}
                            isSelected={statusSet.key === selectedKey}
                        />
                    ))}
                </nav>
            ) : (
                <div className="mx-3.5 rounded-[10px] border border-dashed border-border p-6 text-center">
                    <p className="text-sm text-muted-foreground">
                        No status sets yet. Create one to choose the steps your
                        tasks move through.
                    </p>
                    <Button
                        className="mt-4"
                        size="sm"
                        onClick={() => setIsCreateOpen(true)}
                    >
                        <Plus className="size-4" aria-hidden />
                        New status set
                    </Button>
                </div>
            )}

            <CreateStatusSetDialog
                open={isCreateOpen}
                onOpenChange={setIsCreateOpen}
            />
        </div>
    );
}
