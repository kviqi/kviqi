import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import { emojiTileClass, initialsToneClass } from '@/lib/avatar-tone';
import { cn } from '@/lib/utils';

export interface IUserAvatarProps {
    /** `avatar_emoji` is an agent's emoji picture, shown instead of the initials. */
    user: { name: string; avatar_emoji?: string | null };
    avatarUrl?: string | null;
    /** `tile` gives initials a color of their own and emoji a soft tile, as in Messages. */
    variant?: 'default' | 'tile';
    className?: string;
}

export function UserAvatar({
    user,
    avatarUrl,
    variant = 'default',
    className,
}: IUserAvatarProps) {
    const getInitials = useInitials();
    const emoji = user.avatar_emoji;
    const isTile = variant === 'tile';

    return (
        <Avatar
            className={cn(
                'h-8 w-8 overflow-hidden rounded-full',
                emoji && '@container',
                className,
            )}
        >
            <AvatarImage src={avatarUrl ?? undefined} alt={user.name} />
            <AvatarFallback
                aria-hidden={emoji ? true : undefined}
                className={cn(
                    emoji
                        ? 'rounded-none text-[length:62cqw] leading-none select-none'
                        : 'rounded-lg',
                    emoji && (isTile ? emojiTileClass(emoji) : 'bg-muted'),
                    !emoji &&
                        (isTile
                            ? cn(
                                  'rounded-none font-semibold text-avatar-foreground',
                                  initialsToneClass(user.name),
                              )
                            : 'bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white'),
                )}
            >
                {emoji ?? getInitials(user.name)}
            </AvatarFallback>
        </Avatar>
    );
}
