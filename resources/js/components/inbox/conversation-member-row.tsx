import type { ReactNode } from 'react';
import { UserAvatar } from '@/components/user-avatar';

export interface IConversationMemberRowProps {
    member: { name: string; avatar_emoji?: string | null };
    avatarUrl?: string | null;
    isYou?: boolean;
    /** A line under the name, such as whose agent it is. */
    description?: string;
    /** On the right: "Created it", or Remove. */
    trailing?: ReactNode;
}

/** A person or agent in a chat or channel's members. */
export function ConversationMemberRow({
    member,
    avatarUrl,
    isYou = false,
    description,
    trailing,
}: IConversationMemberRowProps) {
    return (
        <li className="group flex min-h-10 items-center gap-2.5 py-1">
            <UserAvatar
                user={member}
                avatarUrl={avatarUrl}
                variant="tile"
                className="size-7 rounded-[7px] text-xs"
            />
            <div className="min-w-0 flex-1">
                <p className="truncate">
                    {member.name}
                    {isYou ? (
                        <span className="text-muted-foreground"> (you)</span>
                    ) : null}
                </p>
                {description ? (
                    <p className="truncate text-xs text-muted-foreground">
                        {description}
                    </p>
                ) : null}
            </div>
            {trailing}
        </li>
    );
}
