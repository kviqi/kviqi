import { router, usePoll } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { ContainerBriefBar } from '@/components/containers/container-brief-bar';
import {
    BriefBody,
    BriefMeta,
} from '@/components/containers/container-brief-body';
import { ContainerBriefHistorySheet } from '@/components/containers/container-brief-history-sheet';
import { cn } from '@/lib/utils';
import { store as storeBrief } from '@/routes/containers/brief';

type TContainerBriefState =
    App.Actions.ContainerBrief.Data.ContainerBriefStateData;

interface IContainerBriefPanelProps {
    containerPublicId: string;
    brief: TContainerBriefState;
    /** Shows the whole brief from the start, as on a project's overview. */
    defaultExpanded?: boolean;
    className?: string;
}

/** The status brief as a slim tinted bar that expands to the full brief. */
export function ContainerBriefPanel({
    containerPublicId,
    brief,
    defaultExpanded = false,
    className,
}: IContainerBriefPanelProps) {
    const [historyOpen, setHistoryOpen] = useState(false);
    const [expanded, setExpanded] = useState(defaultExpanded);
    const [seenBriefId, setSeenBriefId] = useState<string | null>(
        brief.latest?.public_id ?? null,
    );
    const isGenerating = brief.pending !== null;
    const latest = brief.latest;
    const { start, stop } = usePoll(
        3000,
        { only: ['container_brief'] },
        { autoStart: false },
    );

    if ((latest?.public_id ?? null) !== seenBriefId) {
        setSeenBriefId(latest?.public_id ?? null);

        if (seenBriefId !== null && latest?.status === 'completed') {
            setExpanded(true);
        }
    }

    useEffect(() => {
        if (isGenerating) {
            start();

            return;
        }

        stop();
        // start/stop from usePoll are new functions each render but drive the same poller,
        // so listing them would restart polling on every render.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [isGenerating]);

    if (!brief.can_run && latest === null && !isGenerating) {
        return null;
    }

    const handleRun = (): void => {
        router.post(
            storeBrief.url(containerPublicId),
            {},
            {
                preserveScroll: true,
                only: ['container_brief'],
                onError: (errors) => {
                    const message =
                        errors.brief ?? 'Could not start the status brief';
                    toast.error(Array.isArray(message) ? message[0] : message);
                },
            },
        );
    };

    const isExpanded =
        expanded && !isGenerating && latest?.status === 'completed';

    return (
        <section
            className={cn(
                'mt-3.5 rounded-[10px] border border-primary/15 bg-primary/5 px-3 py-2.5 text-sm',
                className,
            )}
            aria-label="Status brief"
        >
            <ContainerBriefBar
                brief={brief}
                expanded={isExpanded}
                onExpandedChange={setExpanded}
                onShowHistory={() => setHistoryOpen(true)}
                onRun={handleRun}
            />
            {isExpanded && latest ? (
                <div className="mt-3 space-y-3 border-t border-primary/10 pt-3">
                    <BriefMeta brief={latest} />
                    <BriefBody brief={latest} />
                </div>
            ) : null}
            <ContainerBriefHistorySheet
                open={historyOpen}
                briefs={brief.history ?? []}
                onOpenChange={setHistoryOpen}
            />
        </section>
    );
}
