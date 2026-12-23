import { router } from '@inertiajs/react';
import { AgentWorkingDots } from '@/components/agent-runs/agent-run-progress';
import { Spinner } from '@/components/ui/spinner';
import { UserAvatar } from '@/components/user-avatar';
import { useStopAgentRun } from '@/hooks/use-stop-agent-run';

const reloadConversation = (): void => {
    router.reload({
        only: ['conversation', 'messages'],
        showProgress: false,
    });
};

export interface IAgentWorkingRowProps {
    agent: { name: string; avatar_emoji: string | null };
    /** Leaves out the avatar, for a narrow panel. */
    isCompact?: boolean;
    /** Its run waits for a free place on its machine, so it hasn't started. */
    isWaiting: boolean;
    /** Your own live run in this conversation; without it there is no Stop. */
    runPublicId: string | null;
}

/**
 * Says the agent is working on an answer, or waiting to start one, with a Stop
 * button for your own run.
 */
export function AgentWorkingRow({
    agent,
    isCompact = false,
    isWaiting,
    runPublicId,
}: IAgentWorkingRowProps) {
    const { isStopping, stopRun } = useStopAgentRun(reloadConversation);

    return (
        <div className="flex items-center gap-3 px-4 py-2 sm:px-5">
            {isCompact ? null : (
                <UserAvatar
                    user={agent}
                    variant="tile"
                    className="size-9 shrink-0 rounded-lg text-[13px]"
                />
            )}
            <div className="flex min-h-9 min-w-0 items-center gap-2.5 rounded-full border border-border bg-muted py-1 pr-1 pl-3.5">
                <AgentWorkingDots />
                <span
                    className="min-w-0 truncate text-sm text-foreground/80"
                    role="status"
                >
                    {isWaiting
                        ? `${agent.name} is about to start`
                        : `${agent.name} is working on an answer`}
                </span>
                {runPublicId !== null ? (
                    <button
                        type="button"
                        onClick={() => void stopRun(runPublicId)}
                        disabled={isStopping}
                        className="flex h-7 shrink-0 items-center gap-1.5 rounded-full border border-border bg-background px-3 text-[13px] font-medium text-foreground transition-colors hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none disabled:opacity-60 pointer-coarse:h-10"
                    >
                        {isStopping ? <Spinner className="size-3.5" /> : null}
                        Stop
                    </button>
                ) : null}
            </div>
        </div>
    );
}
