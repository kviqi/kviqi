import { Link } from '@inertiajs/react';
import { ArrowLeft, Plus } from 'lucide-react';
import { ChatContextTasks } from '@/components/containers/chat-context-tasks';
import { Button } from '@/components/ui/button';
import { useChatTasks } from '@/hooks/use-chat-tasks';
import type {
    TConversationData,
    TConversationTaskData,
} from '@/lib/conversation-helpers';
import { show as projectAsk } from '@/routes/containers/ask';

export interface IProjectAskChatBannerProps {
    containerPublicId: string;
    conversation: TConversationData;
    attachedTasks: TConversationTaskData[];
}

/**
 * Above an open chat in a project's Ask tab: back to all your chats here,
 * who sees it, a new chat, and the tasks it is about.
 */
export function ProjectAskChatBanner({
    containerPublicId,
    conversation,
    attachedTasks,
}: IProjectAskChatBannerProps) {
    return (
        <>
            <div className="flex items-center justify-between gap-3 border-b px-4 py-2 text-[13px] text-muted-foreground md:px-6">
                <div className="flex min-w-0 items-center gap-3">
                    <Button asChild variant="ghost" size="sm">
                        <Link href={projectAsk.url(containerPublicId)}>
                            <ArrowLeft aria-hidden />
                            All chats
                        </Link>
                    </Button>
                    <span className="hidden truncate sm:inline">
                        Only you and the agent see this chat.
                    </span>
                </div>
                <Button asChild variant="ghost" size="sm">
                    <Link
                        href={projectAsk.url(containerPublicId, {
                            query: { new: 1 },
                        })}
                    >
                        <Plus aria-hidden />
                        New chat
                    </Link>
                </Button>
            </div>
            <ProjectAskChatTasks
                key={conversation.public_id}
                conversation={conversation}
                attachedTasks={attachedTasks}
            />
        </>
    );
}

/** The tasks the open chat is about, under the banner. */
function ProjectAskChatTasks({
    conversation,
    attachedTasks,
}: Omit<IProjectAskChatBannerProps, 'containerPublicId'>) {
    const tasks = useChatTasks({ chat: { conversation, attachedTasks } });

    return (
        <ChatContextTasks
            tasks={tasks}
            canChange={conversation.viewer_is_creator}
            emptyText="the whole project."
            linkTasks
            className="border-b px-4 py-2 md:px-6"
        />
    );
}
