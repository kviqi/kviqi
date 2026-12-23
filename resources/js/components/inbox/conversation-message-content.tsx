import { TaskDescriptionView } from '@/components/containers/task-description-view';
import { ApprovalCard } from '@/components/inbox/approval-card';
import { useMessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';
import { MessageEditForm } from '@/components/inbox/message-actions/message-edit-form';
import { MessageReactions } from '@/components/inbox/message-actions/message-reactions';
import { MessageTaskLink } from '@/components/inbox/message-task-link';
import { cn } from '@/lib/utils';

export interface IConversationMessageContentProps {
    /** The text's size and line height, and the bubble around it when it has one. */
    textClassName: string;
}

/**
 * What a message says: its text, the form while you edit it, or the approval
 * it asks for, then the task it links to and its reactions.
 */
export function ConversationMessageContent({
    textClassName,
}: IConversationMessageContentProps) {
    const { message, isEditing } = useMessageActionsContext();

    return (
        <>
            {isEditing ? (
                <MessageEditForm />
            ) : message.approval ? (
                <div className="mt-1 max-w-2xl">
                    <ApprovalCard
                        approval={message.approval}
                        summary={message.body}
                        proposerName={message.author.name}
                    />
                </div>
            ) : (
                <TaskDescriptionView
                    value={message.body}
                    emptyText=""
                    className={cn('space-y-2', textClassName)}
                />
            )}
            {message.task && !message.approval ? (
                <div className="pt-1">
                    <MessageTaskLink task={message.task} />
                </div>
            ) : null}
            <MessageReactions />
        </>
    );
}
