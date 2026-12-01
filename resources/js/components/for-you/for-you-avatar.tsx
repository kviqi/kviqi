import { UserAvatar } from '@/components/user-avatar';
import { cn } from '@/lib/utils';

export interface IForYouAvatarProps {
    name: string | null;
    isAgent: boolean;
    size?: 'default' | 'lg';
}

/**
 * Who a row is from: an agent on a rounded square, a person on a circle, so
 * the two read apart at a glance.
 */
export function ForYouAvatar({
    name,
    isAgent,
    size = 'default',
}: IForYouAvatarProps) {
    return (
        <UserAvatar
            user={{ name: name ?? 'You' }}
            variant="tile"
            className={cn(
                'shrink-0',
                isAgent ? 'rounded-[9px]' : 'rounded-full',
                size === 'lg' ? 'size-10 text-[13px]' : 'size-8 text-xs',
            )}
        />
    );
}
