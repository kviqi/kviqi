import { Head, setLayoutProps } from '@inertiajs/react';
import { ProjectChannelClosed } from '@/components/containers/project-chat/project-channel-closed';
import { ProjectChannelSetup } from '@/components/containers/project-chat/project-channel-setup';
import { ProjectThreadPage } from '@/components/containers/project-thread-page';
import type { TContainerData } from '@/components/containers/types';
import type {
    TConversationData,
    TConversationMessageData,
} from '@/lib/conversation-helpers';
import { show as showContainer } from '@/routes/containers';

interface IContainerChatPageProps {
    container: TContainerData;
    channel: App.Actions.Container.Data.ProjectChannelData | null;
    /** The channels the viewer could use, while the project has none. */
    linkable_channels?: { public_id: string; name: string }[];
    /** The channel's thread, for someone in it. */
    conversation?: TConversationData;
    messages?: TConversationMessageData[];
}

/** A project's Chat tab: its channel, or a way to give it one. */
export default function ContainerChatPage({
    container,
    channel,
    linkable_channels: linkableChannels = [],
    conversation,
    messages,
}: IContainerChatPageProps) {
    setLayoutProps({
        fullHeight: conversation !== undefined,
        breadcrumbs: [
            { title: container.name, href: showContainer(container.public_id) },
        ],
    });

    return (
        <>
            <Head title={`${container.name} Chat`} />
            <ProjectThreadPage
                container={container}
                conversation={conversation}
                messages={messages}
            >
                {channel === null ? (
                    <ProjectChannelSetup
                        container={container}
                        linkableChannels={linkableChannels}
                    />
                ) : (
                    <ProjectChannelClosed
                        containerPublicId={container.public_id}
                        channel={channel}
                    />
                )}
            </ProjectThreadPage>
        </>
    );
}
