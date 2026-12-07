import { Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { ProjectAskChatRow } from '@/components/containers/project-ask/project-ask-chat-row';
import { Button } from '@/components/ui/button';
import type { TConversationData } from '@/lib/conversation-helpers';
import { show as projectAsk } from '@/routes/containers/ask';

export interface IProjectAskChatListProps {
    containerPublicId: string;
    /** Your chats in the project, newest first. */
    chats: TConversationData[];
}

/**
 * A project's Ask tab without a chat open: your chats with agents about the
 * project, newest first, and a button to start another.
 */
export function ProjectAskChatList({
    containerPublicId,
    chats,
}: IProjectAskChatListProps) {
    return (
        <div className="mt-6 flex max-w-3xl flex-col gap-3">
            <div className="flex items-start justify-between gap-3">
                <div>
                    <h2 className="text-base font-semibold">Your chats</h2>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Only you and the agent see these. Chats you start beside
                        the project's tasks show here too.
                    </p>
                </div>
                <Button asChild size="sm">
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
            <ul aria-label="Your chats" className="-mx-3 flex flex-col">
                {chats.map((chat) => (
                    <li key={chat.public_id}>
                        <ProjectAskChatRow
                            containerPublicId={containerPublicId}
                            chat={chat}
                        />
                    </li>
                ))}
            </ul>
        </div>
    );
}
