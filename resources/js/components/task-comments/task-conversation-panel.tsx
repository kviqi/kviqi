import { memo, useEffect, useId, useMemo, useRef, useState } from 'react';
import type { TContainerMemberData } from '@/components/containers/types';
import { CommentFileAttach } from '@/components/task-comments/comment-file-attach';
import { TaskCommentContext } from '@/components/task-comments/task-comment-context';
import { TaskCommentDialogs } from '@/components/task-comments/task-comment-dialogs';
import { TaskConversationComposer } from '@/components/task-comments/task-conversation-composer';
import { TaskConversationHeader } from '@/components/task-comments/task-conversation-header';
import { TaskConversationList } from '@/components/task-comments/task-conversation-list';
import type { IUseAgentRunsReturn } from '@/hooks/use-agent-runs';
import { useCommentAttachment } from '@/hooks/use-comment-attachment';
import { useTaskConversationComments } from '@/hooks/use-task-conversation-comments';
import { buildTaskConversationItems } from '@/lib/task-conversation';
import type {
    TTaskComposerMode,
    TTaskConversationFilter,
} from '@/lib/task-conversation';

export interface ITaskConversationPanelProps {
    taskPublicId: string;
    members: TContainerMemberData[];
    currentUserEmail: string | null;
    initialCommentsCount: number;
    agentRuns: IUseAgentRunsReturn;
    onDialogOpenChange?(open: boolean): void;
}

/**
 * The task's conversation: comments and agent runs in one chat, filtered to
 * either, with a composer that comments or asks an agent. Both stay live
 * through the workspace's realtime events. Memoized, so typing in the task's
 * details does not re-render it.
 */
export const TaskConversationPanel = memo(function TaskConversationPanel({
    taskPublicId,
    members,
    currentUserEmail,
    initialCommentsCount,
    agentRuns,
    onDialogOpenChange,
}: ITaskConversationPanelProps) {
    const headingId = useId();
    const composerRef = useRef<HTMLDivElement>(null);
    const [filter, setFilter] = useState<TTaskConversationFilter>('all');
    const [mode, setMode] = useState<TTaskComposerMode>('comment');
    const comments = useTaskConversationComments(
        taskPublicId,
        members,
        currentUserEmail,
        initialCommentsCount,
    );
    const items = useMemo(
        () =>
            buildTaskConversationItems(
                comments.comments,
                agentRuns.runs,
                filter,
            ),
        [comments.comments, agentRuns.runs, filter],
    );

    const attachment = useCommentAttachment(taskPublicId, comments.createRoot);
    const hasOpenDialog =
        comments.deleteTarget !== null || comments.todoTarget !== null;

    useEffect(() => {
        onDialogOpenChange?.(hasOpenDialog);
    }, [hasOpenDialog, onDialogOpenChange]);

    useEffect(() => {
        return () => {
            onDialogOpenChange?.(false);
        };
    }, [onDialogOpenChange]);

    const changeMode = (nextMode: TTaskComposerMode): void => {
        setMode(nextMode);

        if (nextMode === 'agent') {
            agentRuns.loadAgents();
        }
    };

    const startWriting = (nextMode: TTaskComposerMode): void => {
        changeMode(nextMode);
        window.requestAnimationFrame(() => {
            composerRef.current
                ?.querySelector<HTMLTextAreaElement>(
                    `[data-composer="${nextMode}"] textarea`,
                )
                ?.focus();
        });
    };

    return (
        <TaskCommentContext.Provider value={comments.actions}>
            <section
                aria-labelledby={headingId}
                className="flex min-h-0 flex-1 flex-col"
            >
                <TaskConversationHeader
                    headingId={headingId}
                    filter={filter}
                    commentsCount={comments.commentsCount}
                    runsCount={agentRuns.runs.length}
                    onFilterChange={setFilter}
                />
                <TaskConversationList
                    items={items}
                    isLoading={comments.isLoading || agentRuns.isLoading}
                    filter={filter}
                    onStopRun={agentRuns.stopRun}
                    onStart={startWriting}
                />
                <TaskConversationComposer
                    ref={composerRef}
                    mode={mode}
                    members={members}
                    comment={{
                        isCreating:
                            comments.isCreating || attachment.isUploading,
                        errors: comments.createErrors,
                        create: attachment.create,
                        attachment: attachment.isAvailable ? (
                            <CommentFileAttach
                                file={attachment.file}
                                onChange={attachment.setFile}
                            />
                        ) : null,
                        onPasteFiles: attachment.isAvailable
                            ? (files) => attachment.setFile(files[0] ?? null)
                            : undefined,
                    }}
                    agentRuns={agentRuns}
                    onModeChange={changeMode}
                />
            </section>
            <TaskCommentDialogs
                deleteTarget={comments.deleteTarget}
                todoTarget={comments.todoTarget}
                isDeleting={comments.isDeleting}
                onDeleteTargetChange={comments.setDeleteTarget}
                onTodoTargetChange={comments.setTodoTarget}
                onConfirmDelete={comments.confirmDelete}
            />
        </TaskCommentContext.Provider>
    );
});
