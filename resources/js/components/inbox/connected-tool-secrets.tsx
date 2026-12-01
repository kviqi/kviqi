import { CopyField } from '@/components/copy-field';
import { Button } from '@/components/ui/button';
import {
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { TConnectedChannelToolData } from '@/lib/conversation-helpers';

export interface IConnectedToolSecretsProps {
    connected: TConnectedChannelToolData;
    channelName: string;
    onDone(): void;
}

/**
 * After connecting: the tool's webhook URL and key, shown this once, and how
 * to post with them.
 */
export function ConnectedToolSecrets({
    connected,
    channelName,
    onDone,
}: IConnectedToolSecretsProps) {
    return (
        <>
            <DialogHeader>
                <DialogTitle>{connected.tool.name} is connected</DialogTitle>
                <DialogDescription>
                    Copy the key now. You won't see it again.
                </DialogDescription>
            </DialogHeader>
            <div className="grid gap-3.5">
                <CopyField
                    label="Webhook URL"
                    hint="For tools that only take a URL, like a Slack webhook"
                    value={connected.webhook_url}
                />
                <CopyField
                    label="Key"
                    hint="Send it as Authorization: Bearer <key>"
                    value={connected.key}
                />
                <div className="grid gap-1.5">
                    <span className="text-[13px] leading-none font-semibold">
                        Try it
                    </span>
                    <pre className="rounded-lg bg-rail px-3 py-2.5 font-mono text-[12.5px] leading-normal whitespace-pre-wrap text-rail-foreground">
                        {`curl -X POST ${connected.hook_url} \\
  -H "Authorization: Bearer ${connected.key}" \\
  -H "Content-Type: application/json" \\
  -d '{"text": "Hello from my tool"}'`}
                    </pre>
                </div>
                <p className="text-[13px] leading-normal text-muted-foreground">
                    It posts only into #{channelName}. Send{' '}
                    <code className="font-mono text-[12.5px]">
                        {'{"text": "…"}'}
                    </code>{' '}
                    with Markdown. Revoke it any time from the channel's
                    details.
                </p>
            </div>
            <DialogFooter>
                <Button type="button" onClick={onDone}>
                    Done
                </Button>
            </DialogFooter>
        </>
    );
}
