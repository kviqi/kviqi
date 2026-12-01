import { useState } from 'react';
import { ConnectToolForm } from '@/components/inbox/connect-tool-form';
import { ConnectedToolSecrets } from '@/components/inbox/connected-tool-secrets';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { channelHeading } from '@/lib/conversation-helpers';
import type { TConnectedChannelToolData } from '@/lib/conversation-helpers';

export interface IConnectToolDialogProps {
    open: boolean;
    onOpenChange(open: boolean): void;
    conversationPublicId: string;
    /** The channel's name, without its `#`. */
    channelName: string;
}

interface IConnectToolStepsProps {
    conversationPublicId: string;
    channelName: string;
    onClose(): void;
}

/** Name and picture first; then the key, once. Mounted while open. */
function ConnectToolSteps({
    conversationPublicId,
    channelName,
    onClose,
}: IConnectToolStepsProps) {
    const [connected, setConnected] =
        useState<TConnectedChannelToolData | null>(null);

    if (connected) {
        return (
            <ConnectedToolSecrets
                connected={connected}
                channelName={channelName}
                onDone={onClose}
            />
        );
    }

    return (
        <>
            <DialogHeader>
                <DialogTitle>Connect a tool</DialogTitle>
                <DialogDescription>
                    Let another tool post alerts and updates into{' '}
                    {channelHeading(channelName)}.
                </DialogDescription>
            </DialogHeader>
            <ConnectToolForm
                conversationPublicId={conversationPublicId}
                onConnected={setConnected}
                onCancel={onClose}
            />
        </>
    );
}

/** Connects a tool to a channel and shows its key and webhook URL once. */
export function ConnectToolDialog({
    open,
    onOpenChange,
    conversationPublicId,
    channelName,
}: IConnectToolDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                {open ? (
                    <ConnectToolSteps
                        conversationPublicId={conversationPublicId}
                        channelName={channelName}
                        onClose={() => onOpenChange(false)}
                    />
                ) : null}
            </DialogContent>
        </Dialog>
    );
}
