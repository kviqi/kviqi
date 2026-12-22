import type { ReactNode } from 'react';
import { ContainerPageHeader } from '@/components/containers/container-page-header';
import { ProjectTabs } from '@/components/containers/project-overview/project-tabs';
import type { TContainerData } from '@/components/containers/types';
import { ConversationThread } from '@/components/inbox/conversation-thread';
import type {
    TConversationData,
    TConversationMessageData,
} from '@/lib/conversation-helpers';
import { cn } from '@/lib/utils';

interface IProjectThreadPageProps {
    container: TContainerData;
    /** The tab's conversation, filling the page under the tabs when it is there. */
    conversation?: TConversationData;
    messages?: TConversationMessageData[];
    /** A line between the tabs and the conversation. */
    banner?: ReactNode;
    /** What the tab shows when there is no conversation. */
    children: ReactNode;
}

/**
 * A project tab that holds a conversation, such as Chat and Ask: the
 * project's header and tabs, then the conversation, or `children` without one.
 * The page sets `fullHeight` while there is a conversation. On phones the
 * conversation leaves out the project's header, which the top bar names,
 * so it keeps most of the screen.
 */
export function ProjectThreadPage({
    container,
    conversation,
    messages = [],
    banner,
    children,
}: IProjectThreadPageProps) {
    return (
        <div className="flex h-full min-h-0 flex-col bg-background">
            <div
                className={cn(
                    'px-4 md:px-6 md:pt-[18px]',
                    !conversation && 'pt-4',
                )}
            >
                <div className={cn(conversation && 'max-md:hidden')}>
                    <ContainerPageHeader container={container} />
                </div>
                <ProjectTabs container={container} />
            </div>
            {conversation ? (
                <>
                    {banner}
                    <div className="flex min-h-0 flex-1">
                        <ConversationThread
                            conversation={conversation}
                            messages={messages}
                        />
                    </div>
                </>
            ) : (
                <div className="px-4 pb-6 md:px-6">{children}</div>
            )}
        </div>
    );
}
