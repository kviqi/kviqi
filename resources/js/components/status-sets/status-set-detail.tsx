import { Link } from '@inertiajs/react';
import { ChevronLeft } from 'lucide-react';
import { useState } from 'react';
import { DeleteStatusDialog } from '@/components/status-sets/delete-status-dialog';
import { DeleteStatusSetDialog } from '@/components/status-sets/delete-status-set-dialog';
import { StatusFlow } from '@/components/status-sets/status-flow';
import { StatusSetEditor } from '@/components/status-sets/status-set-editor';
import { StatusSetNameForm } from '@/components/status-sets/status-set-name-form';
import { StatusSetUsedBy } from '@/components/status-sets/status-set-used-by';
import type {
    TStatusData,
    TStatusSetData,
} from '@/components/status-sets/types';
import { Button } from '@/components/ui/button';
import { replacePageUrlOnClick } from '@/lib/replace-page-url';
import { index as statusSetsIndex } from '@/routes/status-sets';

export interface IStatusSetDetailProps {
    statusSet: TStatusSetData;
}

/**
 * The selected set: its name (edited in place), who uses it, how a task
 * moves through it, and its four status groups.
 */
export function StatusSetDetail({ statusSet }: IStatusSetDetailProps) {
    const [statusPendingDelete, setStatusPendingDelete] =
        useState<TStatusData | null>(null);
    const [isDeleteSetOpen, setIsDeleteSetOpen] = useState(false);

    return (
        <div className="flex min-h-0 min-w-0 flex-1 flex-col overflow-y-auto">
            <header className="sticky top-0 z-10 flex flex-wrap items-start gap-3 border-b border-border bg-background px-4 pt-4 pb-3.5 md:px-7 md:pt-[18px]">
                <Link
                    href={statusSetsIndex.url()}
                    onClick={(event) =>
                        replacePageUrlOnClick(event, statusSetsIndex.url())
                    }
                    className="-ml-2 flex size-11 shrink-0 items-center justify-center rounded-lg text-muted-foreground hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:hidden"
                    aria-label="All status sets"
                >
                    <ChevronLeft className="size-5" aria-hidden />
                </Link>
                <div className="min-w-0 flex-1 space-y-1">
                    <StatusSetNameForm
                        key={`${statusSet.key}:${statusSet.name}`}
                        statusSet={statusSet}
                    />
                    <StatusSetUsedBy containers={statusSet.containers} />
                </div>
                <Button
                    type="button"
                    variant="outline"
                    className="h-11 shrink-0 border-destructive/30 text-destructive hover:bg-destructive/10 hover:text-destructive md:h-[34px]"
                    onClick={() => setIsDeleteSetOpen(true)}
                >
                    Delete set
                </Button>
            </header>

            <div className="space-y-5 px-4 py-[18px] md:px-7">
                <StatusFlow statuses={statusSet.statuses} />
                <p className="max-w-3xl text-[13px] text-muted-foreground">
                    Drag a status to change its order, or drop it in another
                    group to change its type. Order inside a group is the order
                    on the board.
                </p>
                <StatusSetEditor
                    statusSet={statusSet}
                    onDeleteStatus={setStatusPendingDelete}
                />
            </div>

            <DeleteStatusDialog
                status={statusPendingDelete}
                open={statusPendingDelete !== null}
                onOpenChange={(nextOpen) => {
                    if (!nextOpen) {
                        setStatusPendingDelete(null);
                    }
                }}
            />
            <DeleteStatusSetDialog
                statusSet={statusSet}
                open={isDeleteSetOpen}
                onOpenChange={setIsDeleteSetOpen}
            />
        </div>
    );
}
