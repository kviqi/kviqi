import { useState } from 'react';
import {
    BriefBody,
    BriefMeta,
} from '@/components/containers/container-brief-body';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';

type TContainerBrief = App.Actions.ContainerBrief.Data.ContainerBriefData;

interface IContainerBriefHistorySheetProps {
    open: boolean;
    briefs: TContainerBrief[];
    onOpenChange(open: boolean): void;
}

export function ContainerBriefHistorySheet({
    open,
    briefs,
    onOpenChange,
}: IContainerBriefHistorySheetProps) {
    const [selectedId, setSelectedId] = useState<string | null>(null);
    const selected =
        briefs.find((brief) => brief.public_id === selectedId) ?? null;

    const handleOpenChange = (nextOpen: boolean): void => {
        if (!nextOpen) {
            setSelectedId(null);
        }

        onOpenChange(nextOpen);
    };

    return (
        <Sheet open={open} onOpenChange={handleOpenChange}>
            <SheetContent
                side="right"
                className="w-full overflow-y-auto sm:max-w-lg"
            >
                <SheetHeader>
                    <SheetTitle>Status history</SheetTitle>
                    <SheetDescription>
                        Earlier status briefs for this container.
                    </SheetDescription>
                </SheetHeader>
                {selected ? (
                    <div className="space-y-4 px-4 pb-6">
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            className="px-0"
                            onClick={() => setSelectedId(null)}
                        >
                            Back to history
                        </Button>
                        <BriefMeta brief={selected} />
                        {selected.status === 'failed' ? (
                            <p className="text-sm text-destructive">
                                {selected.error_message ??
                                    'Status brief failed.'}
                            </p>
                        ) : (
                            <BriefBody brief={selected} />
                        )}
                    </div>
                ) : (
                    <ul className="space-y-2 px-4 pb-6">
                        {briefs.map((brief) => (
                            <li key={brief.public_id}>
                                <button
                                    type="button"
                                    className="w-full rounded-md border border-border px-3 py-2 text-left hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                    onClick={() =>
                                        setSelectedId(brief.public_id)
                                    }
                                >
                                    <BriefMeta brief={brief} />
                                    <p className="mt-1 line-clamp-2 text-sm text-foreground">
                                        {brief.status === 'failed'
                                            ? (brief.error_message ??
                                              'Status brief failed.')
                                            : (brief.focus ?? 'Status brief')}
                                    </p>
                                </button>
                            </li>
                        ))}
                    </ul>
                )}
            </SheetContent>
        </Sheet>
    );
}
