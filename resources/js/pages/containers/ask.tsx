import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { ProjectAskStart } from '@/components/containers/project-ask/project-ask-start';
import { ProjectThreadPage } from '@/components/containers/project-thread-page';
import type { TContainerData } from '@/components/containers/types';
import { Button } from '@/components/ui/button';
import type { TAgentData } from '@/lib/agent-kinds';
import type {
    TConversationData,
    TConversationMessageData,
} from '@/lib/conversation-helpers';
import { show as showContainer } from '@/routes/containers';
import { show as projectAsk } from '@/routes/containers/ask';

interface IContainerAskPageProps {
    container: TContainerData;
    agents?: TAgentData[];
    /** Your latest chat about the project, when there is one. */
    conversation?: TConversationData;
    messages?: TConversationMessageData[];
}

/** A project's Ask tab: your private chat with an agent about the project. */
export default function ContainerAskPage({
    container,
    agents = [],
    conversation,
    messages,
}: IContainerAskPageProps) {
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
                    <div className="flex items-center justify-between gap-3 border-b px-4 py-2 text-[13px] text-muted-foreground md:px-6">
                        <span>Only you and the agent see this chat.</span>
                        <Button asChild variant="ghost" size="sm">
                            <Link
                                href={projectAsk.url(container.public_id, {
                                    query: { new: 1 },
                                })}
                            >
                                <Plus aria-hidden />
                                New question
                            </Link>
                        </Button>
                    </div>
                }
            >
                <ProjectAskStart
                    containerPublicId={container.public_id}
                    agents={agents}
                />
            </ProjectThreadPage>
        </>
    );
}
