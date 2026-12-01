import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { Button } from '@/components/ui/button';
import { UserAvatar } from '@/components/user-avatar';
import { useNow } from '@/hooks/use-now';
import type { TChannelToolData } from '@/lib/conversation-helpers';
import { formatRelativeTime } from '@/lib/format-relative-time';
import { destroy as destroyTool } from '@/routes/inbox/tools';

export interface IChannelToolCardProps {
    conversationPublicId: string;
    tool: TChannelToolData;
}

/** "last used 13 minutes ago", once the browser's clock is known. */
function lastUsedLabel(
    lastUsedAt: string | null,
    now: Date | null,
): string | null {
    if (lastUsedAt === null) {
        return 'never used';
    }

    if (now === null) {
        return null;
    }

    const relative = formatRelativeTime(lastUsedAt, now);

    return `last used ${/^(Just now|Yesterday)$/.test(relative) ? relative.toLowerCase() : relative}`;
}

/** A connected tool: its picture and name, its key's start, and Revoke. */
export function ChannelToolCard({
    conversationPublicId,
    tool,
}: IChannelToolCardProps) {
    const now = useNow();
    const [isConfirming, setIsConfirming] = useState(false);
    const [isRevoking, setIsRevoking] = useState(false);
    const details = [
        `Key ${tool.token_prefix}…`,
        lastUsedLabel(tool.last_used_at, now),
        tool.created_by_name ? `added by ${tool.created_by_name}` : null,
    ].filter(Boolean);

    const revoke = (): void => {
        router.delete(destroyTool.url([conversationPublicId, tool.public_id]), {
            only: ['tools'],
            preserveScroll: true,
            onStart: () => setIsRevoking(true),
            onSuccess: () => {
                toast.success(`${tool.name} was revoked`);
                setIsConfirming(false);
            },
            onError: () => toast.error(`Could not revoke ${tool.name}`),
            onFinish: () => setIsRevoking(false),
        });
    };

    return (
        <li className="rounded-[10px] border border-border px-3 py-2.5">
            <div className="flex items-center gap-2.5">
                <UserAvatar
                    user={{ name: tool.name, avatar_emoji: tool.avatar_emoji }}
                    variant="tile"
                    className="size-7 rounded-[7px] text-xs"
                />
                <span className="min-w-0 flex-1 truncate font-semibold">
                    {tool.name}
                </span>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => setIsConfirming(true)}
                    className="h-7 rounded-md px-2 text-xs text-destructive hover:text-destructive max-sm:h-9"
                >
                    Revoke
                </Button>
            </div>
            <p className="mt-2 text-[12.5px] text-muted-foreground">
                {details.map((detail, index) => (
                    <span key={detail}>
                        {index > 0 ? ' · ' : null}
                        {index === 0 ? (
                            <code className="font-mono">{detail}</code>
                        ) : (
                            detail
                        )}
                    </span>
                ))}
            </p>
            <ConfirmDestructiveDialog
                open={isConfirming}
                title={`Revoke ${tool.name}?`}
                description={
                    <>
                        Its key stops working right away, so it can no longer
                        post here. Its messages stay. This cannot be undone.
                    </>
                }
                confirmLabel="Revoke tool"
                isProcessing={isRevoking}
                onOpenChange={setIsConfirming}
                onConfirm={revoke}
            />
        </li>
    );
}
