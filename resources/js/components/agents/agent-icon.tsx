import { Bot } from 'lucide-react';
import { UserAvatar } from '@/components/user-avatar';
import { cn } from '@/lib/utils';

export interface IAgentIconProps {
    name: string;
    emoji: string | null;
    className?: string;
}

/**
 * An agent in a picker: its emoji picture when it has one, otherwise a robot.
 */
export function AgentIcon({ name, emoji, className }: IAgentIconProps) {
    if (emoji) {
        return (
            <UserAvatar
                user={{ name, avatar_emoji: emoji }}
                className={className}
            />
        );
    }

    return (
        <Bot className={cn('text-muted-foreground', className)} aria-hidden />
    );
}
