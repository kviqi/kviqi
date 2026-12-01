import { Check } from 'lucide-react';
import { ChannelName } from '@/components/inbox/channel-name';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { channelHeading } from '@/lib/conversation-helpers';
import type { TBrowseChannelData } from '@/lib/conversation-helpers';
import { plural } from '@/lib/plural';

export interface IBrowseChannelRowProps {
    channel: TBrowseChannelData;
    isJoining: boolean;
    /** Another join is under way, so this one waits. */
    disabled: boolean;
    onJoin(): void;
}

/** A public channel: its name, description and size, and Join or Joined. */
export function BrowseChannelRow({
    channel,
    isJoining,
    disabled,
    onJoin,
}: IBrowseChannelRowProps) {
    const details = [
        channel.description,
        plural(channel.people_count, 'member'),
    ]
        .filter(Boolean)
        .join(' · ');

    return (
        <div className="flex min-h-11 items-center gap-2.5 rounded-lg px-2.5 py-2 hover:bg-muted">
            <div className="min-w-0 flex-1">
                <p className="truncate font-semibold">
                    <ChannelName name={channel.name} />
                </p>
                <p className="truncate text-[13px] text-muted-foreground">
                    {details}
                </p>
            </div>
            {channel.joined ? (
                <span className="inline-flex shrink-0 items-center gap-1 text-[13px] font-semibold text-messages-done">
                    <Check className="size-3.5" aria-hidden />
                    Joined
                </span>
            ) : (
                <Button
                    type="button"
                    size="sm"
                    onClick={onJoin}
                    disabled={disabled}
                    aria-label={`Join ${channelHeading(channel.name)}`}
                    className="min-h-9 shrink-0 rounded-[7px] md:min-h-[30px]"
                >
                    {isJoining ? <Spinner /> : null}
                    Join
                </Button>
            )}
        </div>
    );
}
