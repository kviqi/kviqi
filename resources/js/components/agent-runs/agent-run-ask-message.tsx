import { RelativeTime } from '@/components/relative-time';
import { UserAvatar } from '@/components/user-avatar';
import type { TAgentRunData } from '@/hooks/use-agent-runs';
import { WORKING_STRONG_TEXT_CLASS } from '@/lib/agent-run-status';
import { cn } from '@/lib/utils';

export interface IAgentRunAskMessageProps {
    run: TAgentRunData;
}

/**
 * What someone asked an agent to do, as their own message in the task's
 * conversation: "Mia · Asked Scout" and the ask. The agent's answer
 * follows it.
 */
export function AgentRunAskMessage({ run }: IAgentRunAskMessageProps) {
    const requesterName = run.requester_name ?? 'Someone';

    return (
        <article
            aria-label={`${requesterName} asked ${run.agent_name}`}
            className="flex gap-2.5 px-4 py-2 sm:px-5"
        >
            <UserAvatar
                user={{
                    name: requesterName,
                    avatar_emoji: run.requester_avatar_emoji,
                }}
                variant="tile"
                className="size-8 shrink-0 rounded-lg text-xs"
            />
            <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-baseline gap-x-[7px] gap-y-0.5">
                    <span className="text-sm font-bold text-foreground">
                        {requesterName}
                    </span>
                    <RelativeTime value={run.created_at} format="clock" />
                    <span
                        className={cn(
                            'self-center rounded bg-messages-working/15 px-1.5 py-px text-[11px] font-semibold',
                            WORKING_STRONG_TEXT_CLASS,
                        )}
                    >
                        Asked {run.agent_name}
                    </span>
                </div>
                <p className="mt-0.5 text-[14.5px] leading-normal break-words whitespace-pre-wrap text-foreground">
                    {run.prompt}
                </p>
            </div>
        </article>
    );
}
