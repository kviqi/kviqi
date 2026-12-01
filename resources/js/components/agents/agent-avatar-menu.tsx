import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { AgentEmojiPicker } from '@/components/agents/agent-emoji-picker';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { UserAvatar } from '@/components/user-avatar';
import type { IUserAvatarProps } from '@/components/user-avatar';
import { workspaceReloadProps } from '@/lib/workspace-realtime';
import { update as updateAgentAvatar } from '@/routes/agents/avatar';

export interface IAgentAvatarMenuProps {
    agentPublicId: string;
    name: string;
    emoji: string | null;
    variant?: IUserAvatarProps['variant'];
    className?: string;
}

/**
 * Your agent's avatar as a button that opens the emoji picker and saves the
 * pick straight away.
 */
export function AgentAvatarMenu({
    agentPublicId,
    name,
    emoji,
    variant,
    className,
}: IAgentAvatarMenuProps) {
    const [isOpen, setIsOpen] = useState(false);
    const [isSaving, setIsSaving] = useState(false);
    const { props: pageProps } = usePage();

    const save = (avatarEmoji: string | null): void => {
        router.patch(
            updateAgentAvatar.url(agentPublicId),
            { avatar_emoji: avatarEmoji },
            {
                preserveScroll: true,
                preserveState: true,
                only: workspaceReloadProps('agent_identity', pageProps),
                onStart: () => setIsSaving(true),
                onFinish: () => setIsSaving(false),
                onSuccess: () => {
                    setIsOpen(false);
                    toast.success(
                        avatarEmoji ? 'Picture updated' : 'Picture removed',
                    );
                },
                onError: () => toast.error('The picture was not saved'),
            },
        );
    };

    return (
        <DropdownMenu open={isOpen} onOpenChange={setIsOpen}>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    aria-label={`Change ${name}'s picture`}
                    className="shrink-0 rounded-md focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                >
                    <UserAvatar
                        user={{ name, avatar_emoji: emoji }}
                        variant={variant}
                        className={className}
                    />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="w-80 p-2">
                <DropdownMenuLabel className="px-1">Picture</DropdownMenuLabel>
                <AgentEmojiPicker
                    value={emoji}
                    onChange={save}
                    disabled={isSaving}
                    label={`Picture for ${name}`}
                />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
