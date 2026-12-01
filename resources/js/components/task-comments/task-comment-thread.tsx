import { useState } from 'react';
import { TaskCommentComposer } from '@/components/task-comments/task-comment-composer';
import { useTaskCommentContext } from '@/components/task-comments/task-comment-context';
import { TaskCommentRow } from '@/components/task-comments/task-comment-row';
import type { TTaskCommentData } from '@/lib/task-comment-helpers';

export interface ITaskCommentThreadProps {
    comment: TTaskCommentData;
}

/** A comment, its replies indented under it, and the reply box when open. */
export function TaskCommentThread({ comment }: ITaskCommentThreadProps) {
    const actions = useTaskCommentContext();
    const [replyOpen, setReplyOpen] = useState(false);

    return (
        <div>
            <TaskCommentRow
                comment={comment}
                onReply={() => setReplyOpen(true)}
            />

            {comment.replies.map((reply) => (
                <TaskCommentRow key={reply.public_id} comment={reply} isReply />
            ))}

            {replyOpen ? (
                <div className="py-2 pr-4 pl-[52px] sm:pr-5 sm:pl-[62px]">
                    <TaskCommentComposer
                        members={actions.members}
                        placeholder={`Reply to ${comment.author.name}…`}
                        submitLabel="Reply"
                        processing={actions.isCreating}
                        autoFocus
                        onCancel={() => setReplyOpen(false)}
                        onSubmit={async (payload) => {
                            const success = await actions.reply(
                                comment.public_id,
                                payload,
                            );

                            if (success) {
                                setReplyOpen(false);
                            }

                            return success;
                        }}
                    />
                </div>
            ) : null}
        </div>
    );
}
