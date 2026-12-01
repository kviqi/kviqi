import { useState } from 'react';
import { AgentTag } from '@/components/inbox/agent-tag';
import { TaskCommentFiles } from '@/components/project-files/task-comment-files';
import { Reactions } from '@/components/reactions';
import { RelativeTime } from '@/components/relative-time';
import { TaskCommentBody } from '@/components/task-comments/task-comment-body';
import { TaskCommentComposer } from '@/components/task-comments/task-comment-composer';
import { useTaskCommentContext } from '@/components/task-comments/task-comment-context';
import { TaskCommentToolbar } from '@/components/task-comments/task-comment-toolbar';
import { UserAvatar } from '@/components/user-avatar';
import {
    isCommentAuthor,
    taskCommentElementId,
} from '@/lib/task-comment-helpers';
import type { TTaskCommentData } from '@/lib/task-comment-helpers';
import { cn } from '@/lib/utils';

/** The label an agent's question or plan comment carries. */
const COMMENT_KIND_LABELS: Record<App.Enums.TaskCommentAgentKind, string> = {
    question: 'Question',
    plan: 'Plan',
};

export interface ITaskCommentRowProps {
    comment: TTaskCommentData;
    isReply?: boolean;
    /** Root comments can be replied to; replies cannot. */
    onReply?(): void;
}

/**
 * One comment as a chat message: a square avatar, the name and time, the
 * text, its reactions, and a toolbar on hover. Editing swaps the text for a
 * composer.
 */
export function TaskCommentRow({
    comment,
    isReply = false,
    onReply,
}: ITaskCommentRowProps) {
    const actions = useTaskCommentContext();
    const [isEditing, setIsEditing] = useState(false);
    const busy = actions.busyId === comment.public_id;
    const isAgent = comment.author.avatar_emoji !== null;

    return (
        <article
            id={taskCommentElementId(comment.public_id)}
            // Focusable from script, so a link to the comment can land on it.
            tabIndex={-1}
            aria-label={`Comment from ${comment.author.name}`}
            className={cn(
                'group relative flex gap-2.5 py-2 pr-4 transition-colors outline-none focus-within:bg-muted/50 hover:bg-muted/50 focus:bg-messages-highlight sm:pr-5',
                isReply ? 'pl-[52px] sm:pl-[62px]' : 'pl-4 sm:pl-5',
                isEditing &&
                    'bg-messages-highlight hover:bg-messages-highlight',
            )}
        >
            <UserAvatar
                user={comment.author}
                variant="tile"
                className={cn(
                    'shrink-0',
                    isReply
                        ? 'size-[26px] rounded-[7px] text-[10.5px]'
                        : 'size-8 rounded-lg text-xs',
                )}
            />
            <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-baseline gap-x-[7px] gap-y-0.5">
                    <span className="text-sm font-bold text-foreground">
                        {comment.author.name}
                    </span>
                    {isAgent ? <AgentTag className="self-center" /> : null}
                    {comment.agent_kind ? (
                        <AgentTag
                            label={COMMENT_KIND_LABELS[comment.agent_kind]}
                            className="self-center bg-warning/15 text-foreground"
                        />
                    ) : null}
                    <RelativeTime value={comment.created_at} format="clock" />
                    {comment.edited_at ? (
                        <span className="text-xs text-muted-foreground">
                            (edited)
                        </span>
                    ) : null}
                </div>

                {isEditing ? (
                    <div className="mt-1.5">
                        <TaskCommentComposer
                            members={actions.members}
                            initialBody={comment.body}
                            initialMentions={comment.mentions}
                            submitLabel="Save"
                            processing={busy}
                            autoFocus
                            onCancel={() => setIsEditing(false)}
                            onSubmit={async (payload) => {
                                const success = await actions.update(
                                    comment.public_id,
                                    payload,
                                );

                                if (success) {
                                    setIsEditing(false);
                                }

                                return success;
                            }}
                        />
                    </div>
                ) : (
                    <TaskCommentBody comment={comment} />
                )}

                <TaskCommentFiles commentPublicId={comment.public_id} />

                <Reactions
                    reactions={comment.reactions}
                    disabled={busy}
                    onToggle={(emoji) =>
                        actions.toggleReaction(comment.public_id, emoji)
                    }
                />

                {!isEditing ? (
                    <TaskCommentToolbar
                        authorName={comment.author.name}
                        busy={busy}
                        canManage={isCommentAuthor(
                            comment.author.email,
                            actions.currentUserEmail,
                        )}
                        onReply={onReply}
                        onToggleReaction={(emoji) =>
                            actions.toggleReaction(comment.public_id, emoji)
                        }
                        onAddTodo={() => actions.addTodo(comment)}
                        onEdit={() => setIsEditing(true)}
                        onDelete={() => actions.requestDelete(comment)}
                    />
                ) : null}
            </div>
        </article>
    );
}
