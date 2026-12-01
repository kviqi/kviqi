import { AgentRunOutcome } from '@/components/agent-runs/agent-run-outcome';
import { AgentRunWorkingPill } from '@/components/agent-runs/agent-run-working-pill';
import { TaskDescriptionView } from '@/components/containers/task-description-view';
import { AgentTag } from '@/components/inbox/agent-tag';
import { RelativeTime } from '@/components/relative-time';
import { UserAvatar } from '@/components/user-avatar';
import type { TAgentRunData } from '@/hooks/use-agent-runs';

export interface IAgentRunMessageProps {
    run: TAgentRunData;
    onStop(runPublicId: string): Promise<void>;
}

/**
 * An agent run as a message from the agent: its answer, and how the run went,
 * or that it is still working. The ask shows before it as the asker's own
 * message (`AgentRunAskMessage`); when the asker is unknown, this quotes it.
 */
export function AgentRunMessage({ run, onStop }: IAgentRunMessageProps) {
    return (
        <article
            aria-label={`Run by ${run.agent_name}`}
            className="flex gap-2.5 bg-muted/50 px-4 py-2 sm:px-5"
        >
            <UserAvatar
                user={{
                    name: run.agent_name,
                    avatar_emoji: run.agent_avatar_emoji,
                }}
                variant="tile"
                className="size-8 shrink-0 rounded-lg text-xs"
            />
            <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-center gap-x-[7px] gap-y-0.5">
                    <span className="text-sm font-bold text-foreground">
                        {run.agent_name}
                    </span>
                    <AgentTag />
                    <RelativeTime value={run.created_at} format="clock" />
                </div>
                {run.requester_name === null ? (
                    <p className="mt-1 border-l-2 border-messages-working/50 pl-2.5 text-[13.5px] break-words whitespace-pre-wrap text-muted-foreground">
                        <span className="font-semibold text-foreground/80">
                            Asked:{' '}
                        </span>
                        {run.prompt}
                    </p>
                ) : null}
                {run.answer ? (
                    <TaskDescriptionView
                        value={run.answer}
                        emptyText=""
                        className="mt-1.5 space-y-2 text-[14.5px] leading-normal [&_li]:text-[14.5px] [&_p]:text-[14.5px]"
                    />
                ) : null}
                {run.is_active ? (
                    <AgentRunWorkingPill run={run} onStop={onStop} />
                ) : (
                    <AgentRunOutcome run={run} />
                )}
            </div>
        </article>
    );
}
