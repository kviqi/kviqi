import { Head, setLayoutProps } from '@inertiajs/react';
import { ProjectAskChatBanner } from '@/components/containers/project-ask/project-ask-chat-banner';
import { ProjectAskChatList } from '@/components/containers/project-ask/project-ask-chat-list';
import { ProjectAskStart } from '@/components/containers/project-ask/project-ask-start';
import { ProjectThreadPage } from '@/components/containers/project-thread-page';
import type { TContainerData } from '@/components/containers/types';
import { usePageQuery } from '@/hooks/use-page-query';
import type { TAgentData } from '@/lib/agent-kinds';
import type {
    TConversationData,
    TConversationMessageData,
    TConversationTaskData,
} from '@/lib/conversation-helpers';
import { show as showContainer } from '@/routes/containers';

interface IContainerAskPageProps {
    container: TContainerData;
    /** Your chats with agents in the project, newest first. */
    chats?: TConversationData[];
    agents?: TAgentData[];
    /** The chat `?chat=` opens, when it is one of yours here. */
    conversation?: TConversationData;
    messages?: TConversationMessageData[];
    /** The tasks the open chat is about. */
    attached_tasks?: TConversationTaskData[];
}

/**
 * A project's Ask tab: your private chats with agents about the project.
 * `?chat=` opens one, `?new=1` starts another, and otherwise it lists them
 * (or starts the first when there is none).
 */
export default function ContainerAskPage({
    container,
    chats = [],
    agents = [],
    conversation,
    messages,
    attached_tasks: attachedTasks = [],
}: IContainerAskPageProps) {
    const query = usePageQuery();
    const isStartingChat = query.has('new') || chats.length === 0;

    setLayoutProps({
        fullHeight: conversation !== undefined,
        breadcrumbs: [
            { title: container.name, href: showContainer(container.public_id) },
        ],
    });

    return (
        <>
            <Head title={`${container.name} Ask`} />
            <ProjectThreadPage
                container={container}
                conversation={conversation}
                messages={messages}
                banner={
                    conversation ? (
                        <ProjectAskChatBanner
                            containerPublicId={container.public_id}
                            conversation={conversation}
                            attachedTasks={attachedTasks}
                        />
                    ) : null
                }
            >
                {isStartingChat ? (
                    <ProjectAskStart
                        containerPublicId={container.public_id}
                        agents={agents}
                        hasChats={chats.length > 0}
                    />
                ) : (
                    <ProjectAskChatList
                        containerPublicId={container.public_id}
                        chats={chats}
                    />
                )}
            </ProjectThreadPage>
        </>
    );
}
