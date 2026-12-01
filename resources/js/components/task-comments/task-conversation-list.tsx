import { Fragment } from 'react';
import { AgentRunAskMessage } from '@/components/agent-runs/agent-run-ask-message';
import { AgentRunMessage } from '@/components/agent-runs/agent-run-message';
import { DayDivider } from '@/components/day-divider';
import { JumpToNewestButton } from '@/components/jump-to-newest-button';
import { TaskCommentThread } from '@/components/task-comments/task-comment-thread';
import { TaskConversationEmptyState } from '@/components/task-comments/task-conversation-empty-state';
import { Skeleton } from '@/components/ui/skeleton';
import { useStickToBottom } from '@/hooks/use-stick-to-bottom';
import { isSameDay } from '@/lib/conversation-helpers';
import type {
    TTaskComposerMode,
    TTaskConversationFilter,
    TTaskConversationItem,
} from '@/lib/task-conversation';

export interface ITaskConversationListProps {
    items: TTaskConversationItem[];
    isLoading: boolean;
    filter: TTaskConversationFilter;
    onStopRun(runPublicId: string): Promise<void>;
    onStart(mode: TTaskComposerMode): void;
}

/**
 * Comments and agent runs by time, with a divider for each day. It opens at
 * the newest and follows new ones while you are at the bottom.
 */
export function TaskConversationList({
    items,
    isLoading,
    filter,
    onStopRun,
    onStart,
}: ITaskConversationListProps) {
    const newest = items.at(-1);
    const { scrollRef, contentRef, onScroll, hasNewBelow, jumpToBottom } =
        useStickToBottom({
            newestKey: newest?.key ?? null,
            newestIsMine: false,
            startsAtBottom: true,
        });

    return (
        <div className="relative flex min-h-0 flex-1 flex-col">
            <div
                ref={scrollRef}
                onScroll={onScroll}
                role="log"
                aria-label="Conversation"
                aria-busy={isLoading}
                className="min-h-0 flex-1 overflow-y-auto pb-2"
            >
                <div
                    ref={contentRef}
                    className="flex min-h-full flex-col justify-end pt-2"
                >
                    {isLoading && items.length === 0 ? (
                        <ConversationSkeleton />
                    ) : null}
                    {!isLoading && items.length === 0 ? (
                        <TaskConversationEmptyState
                            filter={filter}
                            onStart={onStart}
                        />
                    ) : null}
                    {items.map((item, index) => {
                        const previous = items[index - 1];
                        const startsDay =
                            !previous || !isSameDay(previous.at, item.at);

                        return (
                            <Fragment key={item.key}>
                                {startsDay ? (
                                    <DayDivider
                                        iso={item.at}
                                        className="px-4 py-2 sm:px-5"
                                    />
                                ) : null}
                                {item.kind === 'comment' ? (
                                    <TaskCommentThread comment={item.comment} />
                                ) : item.kind === 'ask' ? (
                                    <AgentRunAskMessage run={item.run} />
                                ) : (
                                    <AgentRunMessage
                                        run={item.run}
                                        onStop={onStopRun}
                                    />
                                )}
                            </Fragment>
                        );
                    })}
                </div>
            </div>
            {hasNewBelow ? (
                <JumpToNewestButton
                    label="New in the conversation"
                    onClick={jumpToBottom}
                />
            ) : null}
        </div>
    );
}

function ConversationSkeleton() {
    return (
        <div className="space-y-4 px-4 py-2 sm:px-5">
            {['w-3/4', 'w-1/2', 'w-2/3'].map((width) => (
                <div key={width} className="flex gap-2.5">
                    <Skeleton className="size-8 shrink-0 rounded-lg" />
                    <div className="flex-1 space-y-2">
                        <Skeleton className="h-3.5 w-28" />
                        <Skeleton className={`h-3.5 ${width}`} />
                    </div>
                </div>
            ))}
        </div>
    );
}
