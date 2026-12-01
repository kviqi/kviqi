import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { BrowseChannelRow } from '@/components/inbox/browse-channel-row';
import { DialogSearchInput } from '@/components/inbox/dialog-search-input';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Skeleton } from '@/components/ui/skeleton';
import { channelHeading } from '@/lib/conversation-helpers';
import type { TBrowseChannelData } from '@/lib/conversation-helpers';
import { join as joinChannel } from '@/routes/inbox/channels';

export interface IBrowseChannelsDialogProps {
    open: boolean;
    onOpenChange(open: boolean): void;
    /** The public channels in the stack; undefined while loading. */
    channels: TBrowseChannelData[] | undefined;
    onNewChannel(): void;
}

interface IChannelSearchProps {
    channels: TBrowseChannelData[] | undefined;
    onClose(): void;
}

function matchesQuery(channel: TBrowseChannelData, query: string): boolean {
    const needle = query.trim().toLowerCase().replace(/^#/, '');

    return (
        channel.name.toLowerCase().includes(needle) ||
        (channel.description ?? '').toLowerCase().includes(needle)
    );
}

/** The search and the list, mounted while the dialog is open. */
function ChannelSearch({ channels, onClose }: IChannelSearchProps) {
    const [query, setQuery] = useState('');
    const [joiningId, setJoiningId] = useState<string | null>(null);
    const matches = channels?.filter((channel) => matchesQuery(channel, query));

    const join = (channel: TBrowseChannelData): void => {
        router.post(
            joinChannel.url(channel.public_id),
            {},
            {
                onStart: () => setJoiningId(channel.public_id),
                onSuccess: () => {
                    toast.success(`You joined ${channelHeading(channel.name)}`);
                    onClose();
                },
                onError: () =>
                    toast.error(
                        `Could not join ${channelHeading(channel.name)}`,
                    ),
                onFinish: () => setJoiningId(null),
            },
        );
    };

    return (
        <div className="grid gap-1.5">
            <DialogSearchInput
                value={query}
                onChange={setQuery}
                label="Search channels"
            />
            {matches === undefined ? (
                <div className="space-y-2 py-1" aria-hidden>
                    <Skeleton className="h-12 w-full" />
                    <Skeleton className="h-12 w-full" />
                </div>
            ) : matches.length === 0 ? (
                <p className="px-2 py-4 text-center text-sm text-muted-foreground">
                    {channels?.length === 0
                        ? 'No public channels yet. Make the first one.'
                        : 'No channels match.'}
                </p>
            ) : (
                <ul aria-label="Channels" className="max-h-80 overflow-y-auto">
                    {matches.map((channel) => (
                        <li key={channel.public_id}>
                            <BrowseChannelRow
                                channel={channel}
                                isJoining={joiningId === channel.public_id}
                                disabled={joiningId !== null}
                                onJoin={() => join(channel)}
                            />
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

/** The public channels in the stack, to join; or make a new one. */
export function BrowseChannelsDialog({
    open,
    onOpenChange,
    channels,
    onNewChannel,
}: IBrowseChannelsDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Browse channels</DialogTitle>
                    <DialogDescription>
                        Public channels in your stack.
                    </DialogDescription>
                </DialogHeader>
                {open ? (
                    <ChannelSearch
                        channels={channels}
                        onClose={() => onOpenChange(false)}
                    />
                ) : null}
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={onNewChannel}
                        className="sm:mr-auto"
                    >
                        New channel
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                    >
                        Done
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
