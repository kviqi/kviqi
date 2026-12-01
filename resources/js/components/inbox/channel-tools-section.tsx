import { useState } from 'react';
import { ChannelToolCard } from '@/components/inbox/channel-tool-card';
import { ConnectToolDialog } from '@/components/inbox/connect-tool-dialog';
import { DetailsSectionHeading } from '@/components/inbox/details-section-heading';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import type {
    TChannelToolData,
    TConversationData,
} from '@/lib/conversation-helpers';
import { conversationTitle } from '@/lib/conversation-helpers';

export interface IChannelToolsSectionProps {
    conversation: TConversationData;
    /** Undefined while loading. */
    tools: TChannelToolData[] | undefined;
}

/**
 * "Connected tools", for the channel's creator and stack admins: each tool
 * with its key's start and Revoke, and Connect a tool.
 */
export function ChannelToolsSection({
    conversation,
    tools,
}: IChannelToolsSectionProps) {
    const [isConnecting, setIsConnecting] = useState(false);

    return (
        <section className="space-y-2">
            <DetailsSectionHeading
                title="Connected tools"
                action={
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => setIsConnecting(true)}
                        className="h-7 rounded-md px-2 text-xs max-sm:h-9"
                    >
                        Connect a tool
                    </Button>
                }
            />
            {tools === undefined ? (
                <Skeleton className="h-16 w-full rounded-[10px]" />
            ) : tools.length === 0 ? (
                <p className="text-[13px] leading-relaxed text-muted-foreground">
                    No tools yet. Connect one to post alerts or updates here.
                </p>
            ) : (
                <ul className="space-y-2">
                    {tools.map((tool) => (
                        <ChannelToolCard
                            key={tool.public_id}
                            conversationPublicId={conversation.public_id}
                            tool={tool}
                        />
                    ))}
                </ul>
            )}
            <p className="text-[12.5px] leading-normal text-muted-foreground">
                Tools post with their own key, only into this channel. Only the
                creator and stack admins see this.
            </p>
            <ConnectToolDialog
                open={isConnecting}
                onOpenChange={setIsConnecting}
                conversationPublicId={conversation.public_id}
                channelName={conversationTitle(conversation)}
            />
        </section>
    );
}
