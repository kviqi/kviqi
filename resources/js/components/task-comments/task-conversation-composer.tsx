import { Bot, MessageSquare } from 'lucide-react';
import type { ReactNode, Ref } from 'react';
import { AskAgentForm } from '@/components/agent-runs/ask-agent-form';
import { CostNote } from '@/components/agents/cost-note';
import type { TContainerMemberData } from '@/components/containers/types';
import { SegmentedControl } from '@/components/segmented-control';
import { TaskCommentComposer } from '@/components/task-comments/task-comment-composer';
import type { ITaskCommentBodyPayload } from '@/components/task-comments/task-comment-context';
import TextLink from '@/components/text-link';
import type { IUseAgentRunsReturn } from '@/hooks/use-agent-runs';
import type { TTaskComposerMode } from '@/lib/task-conversation';
import { index as agentsIndex } from '@/routes/agents';

export interface ITaskConversationComposerProps {
    ref?: Ref<HTMLDivElement>;
    mode: TTaskComposerMode;
    members: TContainerMemberData[];
    comment: {
        isCreating: boolean;
        errors: Record<string, string>;
        create(payload: ITaskCommentBodyPayload): Promise<boolean>;
        /** A way to attach a file, beside the @ button. */
        attachment?: ReactNode;
        /** Attaches screenshots pasted into the comment box. */
        onPasteFiles?(files: File[]): void;
    };
    agentRuns: IUseAgentRunsReturn;
    onModeChange(mode: TTaskComposerMode): void;
}

/**
 * The box under the conversation. "Comment" posts a comment; "Ask an agent"
 * starts a run on the task. Both keep their text while you switch.
 */
export function TaskConversationComposer({
    ref,
    mode,
    members,
    comment,
    agentRuns,
    onModeChange,
}: ITaskConversationComposerProps) {
    const modeSwitch = (
        <SegmentedControl
            aria-label="Send as"
            value={mode}
            onChange={onModeChange}
            size="sm"
            options={[
                { value: 'comment', label: 'Comment', icon: MessageSquare },
                { value: 'agent', label: 'Ask an agent', icon: Bot },
            ]}
        />
    );
    const { agents } = agentRuns;

    return (
        <div ref={ref} className="shrink-0 px-4 pt-1 pb-4 sm:px-5">
            <div data-composer="comment" hidden={mode !== 'comment'}>
                <TaskCommentComposer
                    members={members}
                    processing={comment.isCreating}
                    errors={comment.errors}
                    toolbarStart={modeSwitch}
                    attachment={comment.attachment}
                    onPasteFiles={comment.onPasteFiles}
                    onSubmit={comment.create}
                />
            </div>
            <div data-composer="agent" hidden={mode !== 'agent'}>
                {agents === null || agents.length > 0 ? (
                    <AskAgentForm
                        agents={agents ?? []}
                        isStarting={agentRuns.isStarting}
                        startRun={agentRuns.startRun}
                        toolbarStart={modeSwitch}
                    />
                ) : (
                    <div className="space-y-2.5 rounded-[10px] border border-input p-3">
                        {modeSwitch}
                        <p className="text-sm text-muted-foreground">
                            You have no agents yet. Make one on the{' '}
                            <TextLink href={agentsIndex()}>
                                Agents page
                            </TextLink>
                            , then ask it to work on this task.
                        </p>
                    </div>
                )}
            </div>
            {agentRuns.totalCostUsd > 0 ? (
                <div className="mt-1.5 px-0.5">
                    <CostNote
                        label="Agent runs on this task cost"
                        costUsd={agentRuns.totalCostUsd}
                        suffix="so far"
                    />
                </div>
            ) : null}
        </div>
    );
}
