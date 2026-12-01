import { router, usePoll } from '@inertiajs/react';
import { Sparkles } from 'lucide-react';
import { useEffect } from 'react';
import { toast } from 'sonner';
import { StandupCardBody } from '@/components/dashboard/standup-card-body';
import { formatLastRun } from '@/components/dashboard/standup-types';
import type { TStandupDashboard } from '@/components/dashboard/standup-types';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useNow } from '@/hooks/use-now';
import { store as storeStandup } from '@/routes/standup';

export interface IStandupCardProps {
    standup: TStandupDashboard;
}

/** Your AI standup: run it, watch it write, and read the latest ones. */
export function StandupCard({ standup }: IStandupCardProps) {
    const now = useNow();
    const isGenerating =
        standup.pending?.status === 'queued' ||
        standup.pending?.status === 'processing';

    const { start, stop } = usePoll(
        3000,
        { only: ['standup'] },
        { autoStart: false },
    );

    const handleRun = (): void => {
        router.post(
            storeStandup.url(),
            {},
            {
                preserveScroll: true,
                onSuccess: () => toast.success('Standup started'),
                onError: (errors) => {
                    const message = errors.standup ?? 'Could not start standup';
                    toast.error(Array.isArray(message) ? message[0] : message);
                },
            },
        );
    };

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

    return (
        <section
            aria-labelledby="standup-heading"
            className="rounded-xl border border-border bg-card p-4 text-card-foreground"
        >
            <div className="flex items-center gap-2.5">
                <span className="inline-flex size-[30px] shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                    <Sparkles
                        className="size-4"
                        strokeWidth={1.8}
                        aria-hidden
                    />
                </span>
                <div className="min-w-0 flex-1">
                    <h2 id="standup-heading" className="text-base font-bold">
                        Standup
                    </h2>
                    <p className="mt-px min-h-4 truncate text-[12.5px] text-muted-foreground">
                        {standup.last_ran_at && now
                            ? formatLastRun(standup.last_ran_at, now)
                            : standup.last_ran_at
                              ? null
                              : 'Sums up your work since the last run'}
                    </p>
                </div>
                <Button
                    variant="outline"
                    size="sm"
                    className="min-h-11 md:min-h-[30px]"
                    onClick={handleRun}
                    disabled={!standup.can_run || isGenerating}
                >
                    {isGenerating ? <Spinner /> : null}
                    {isGenerating ? 'Running' : 'Run standup'}
                </Button>
            </div>
            <div className="mt-3 border-t border-border/70 pt-2.5">
                <StandupCardBody
                    standup={standup}
                    isGenerating={isGenerating}
                />
            </div>
        </section>
    );
}
