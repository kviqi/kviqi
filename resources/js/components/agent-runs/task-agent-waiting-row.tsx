import { MessageCircleQuestion, NotebookText, Play } from 'lucide-react';
import { toast } from 'sonner';
import { RelativeTime } from '@/components/relative-time';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { UserAvatar } from '@/components/user-avatar';
import type { TTaskAgentStateData } from '@/hooks/use-agent-runs';
import { focusTaskComment } from '@/lib/task-comment-helpers';

export interface ITaskAgentWaitingRowProps {
    state: TTaskAgentStateData;
    /** Start work is posting for this agent. */
    isStarting: boolean;
    onStartWork(): void;
}

/** What one waiting agent says, in words, and the hint for you when it waits on you. */
function waitingText(state: TTaskAgentStateData): {
    title: string;
    hint: string | null;
} {
    const isPlanning = state.state === 'planning';

    if (isPlanning && state.comment_public_id === null) {
        return { title: `${state.agent_name} is planning…`, hint: null };
    }

    if (state.waiting_for_you) {
        return isPlanning
            ? {
                  title: `${state.agent_name} has a plan`,
                  hint: 'Reply in the plan’s thread to talk it through.',
              }
            : {
                  title: `${state.agent_name} is waiting for you`,
                  hint: 'Reply in the thread to let it carry on.',
              };
    }

    const waitingFor = state.waiting_for_name ?? 'an answer';

    return {
        title: isPlanning
            ? `${state.agent_name} has a plan, waiting for ${waitingFor}`
            : `${state.agent_name} is waiting for ${waitingFor}`,
        hint: null,
    };
}

/**
 * One agent waiting on the task: for an answer to its question, or with a
 * plan. It links to that comment, and the requester can start the planned
 * work from here. While it makes its first plan there is no comment yet, so
 * it only says it is planning.
 */
export function TaskAgentWaitingRow({
    state,
    isStarting,
    onStartWork,
}: ITaskAgentWaitingRowProps) {
    const isPlanning = state.state === 'planning';
    const { title, hint } = waitingText(state);
    const commentPublicId = state.comment_public_id;
    const CommentIcon = isPlanning ? NotebookText : MessageCircleQuestion;

    const openComment = (): void => {
        if (commentPublicId !== null && !focusTaskComment(commentPublicId)) {
            toast.info('It is in the comments, still loading.');
        }
    };

    return (
        <li className="flex flex-wrap items-center gap-x-3 gap-y-1.5 rounded-[10px] border border-warning/40 bg-warning/10 py-2 pr-2.5 pl-3">
            <UserAvatar
                user={{
                    name: state.agent_name,
                    avatar_emoji: state.agent_avatar_emoji,
                }}
                variant="tile"
                className="size-7 shrink-0 rounded-[7px] text-[11px] ring-1 ring-warning/40"
            />
            <p role="status" className="min-w-0 flex-1 text-sm">
                <span className="font-bold">{title}</span>
                {hint ? (
                    <span className="text-muted-foreground"> · {hint}</span>
                ) : null}
            </p>
            <RelativeTime value={state.since} className="shrink-0" />
            {commentPublicId !== null ? (
                <button
                    type="button"
                    onClick={openComment}
                    className="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-[7px] px-2 text-[13px] font-semibold text-primary hover:bg-background/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:min-h-8"
                >
                    <CommentIcon className="size-4" aria-hidden />
                    {isPlanning ? 'See the plan' : 'See the question'}
                </button>
            ) : null}
            {isPlanning && state.waiting_for_you && commentPublicId !== null ? (
                <Button
                    type="button"
                    size="sm"
                    onClick={onStartWork}
                    disabled={isStarting}
                    className="h-11 shrink-0 md:h-8"
                >
                    {isStarting ? <Spinner /> : <Play aria-hidden />}
                    Start work
                </Button>
            ) : null}
        </li>
    );
}
