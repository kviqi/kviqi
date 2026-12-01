import { useState } from 'react';
import { ChannelDialog } from '@/components/inbox/channel-dialog';
import { CHANNEL_VISIBILITY_OPTIONS } from '@/components/inbox/channel-form-fields';
import { DetailsSectionHeading } from '@/components/inbox/details-section-heading';
import { Button } from '@/components/ui/button';
import type { TConversationData } from '@/lib/conversation-helpers';

export interface IChannelAboutSectionProps {
    conversation: TConversationData;
}

/**
 * A channel's description and who can join it. Its creator and stack admins
 * change both in Edit.
 */
export function ChannelAboutSection({
    conversation,
}: IChannelAboutSectionProps) {
    const [isEditing, setIsEditing] = useState(false);
    const visibility =
        CHANNEL_VISIBILITY_OPTIONS.find(
            (option) => option.value === conversation.visibility,
        ) ?? CHANNEL_VISIBILITY_OPTIONS[0];
    const VisibilityIcon = visibility.icon;

    return (
        <section className="space-y-2">
            <DetailsSectionHeading
                title="About"
                action={
                    conversation.can_manage ? (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => setIsEditing(true)}
                            aria-label="Edit channel"
                            className="h-7 rounded-md px-2 text-xs max-sm:h-9"
                        >
                            Edit
                        </Button>
                    ) : null
                }
            />
            <p className="leading-normal text-foreground/90">
                {conversation.description || (
                    <span className="text-muted-foreground">
                        No description yet.
                    </span>
                )}
            </p>
            <p className="flex items-start gap-1.5 text-[12.5px] leading-normal text-muted-foreground">
                <VisibilityIcon
                    aria-hidden
                    className="mt-0.5 size-3.5 shrink-0"
                />
                <span>
                    <span className="font-semibold text-foreground/80">
                        {visibility.label}
                    </span>
                    {' · '}
                    {visibility.hint}
                </span>
            </p>
            {conversation.can_manage ? (
                <ChannelDialog
                    open={isEditing}
                    onOpenChange={setIsEditing}
                    conversation={conversation}
                />
            ) : null}
        </section>
    );
}
