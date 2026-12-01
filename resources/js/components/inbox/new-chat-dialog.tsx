import { Form, Link } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import type { TAgentData } from '@/lib/agent-kinds';
import { AGENT_KIND_LABELS } from '@/lib/agent-kinds';
import { CHAT_TITLE_MAX_LENGTH } from '@/lib/conversation-helpers';
import { index as agentsIndex } from '@/routes/agents';
import { store as storeChat } from '@/routes/inbox/chats';

export interface INewChatDialogProps {
    open: boolean;
    onOpenChange(open: boolean): void;
    /** Undefined while the list is loading. */
    agents: TAgentData[] | undefined;
    initialAgentPublicId?: string | null;
}

/**
 * Starts a chat with one of your agents, optionally with its first message.
 */
export function NewChatDialog({
    open,
    onOpenChange,
    agents,
    initialAgentPublicId = null,
}: INewChatDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>New chat</DialogTitle>
                    <DialogDescription>
                        Talk to one of your agents about anything. It remembers
                        the chat.
                    </DialogDescription>
                </DialogHeader>
                {open ? (
                    <NewChatForm
                        key={initialAgentPublicId ?? 'new'}
                        agents={agents}
                        initialAgentPublicId={initialAgentPublicId}
                        onClose={() => onOpenChange(false)}
                    />
                ) : null}
            </DialogContent>
        </Dialog>
    );
}

interface INewChatFormProps {
    agents: TAgentData[] | undefined;
    initialAgentPublicId: string | null;
    onClose(): void;
}

function NewChatForm({
    agents,
    initialAgentPublicId,
    onClose,
}: INewChatFormProps) {
    const [agentPublicId, setAgentPublicId] = useState(
        initialAgentPublicId ?? '',
    );
    const selectedAgentPublicId =
        agentPublicId || (agents?.length === 1 ? agents[0].public_id : '');

    return (
        <Form
            {...storeChat.form()}
            disableWhileProcessing
            onSuccess={onClose}
            onError={() => toast.error('The chat was not started')}
            className="space-y-4"
        >
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <input
                            type="hidden"
                            name="agent_public_id"
                            value={selectedAgentPublicId}
                        />
                        <Label htmlFor="new-chat-agent">Agent</Label>
                        {agents === undefined ? (
                            <Skeleton className="h-9 w-full" />
                        ) : agents.length === 0 ? (
                            <p className="rounded-md border border-dashed border-border p-3 text-sm text-muted-foreground">
                                You have no agents you can chat with yet.{' '}
                                <Link
                                    href={agentsIndex()}
                                    className="font-medium text-foreground underline underline-offset-2"
                                >
                                    Create one in Agents
                                </Link>
                                .
                            </p>
                        ) : (
                            <Select
                                value={selectedAgentPublicId}
                                onValueChange={setAgentPublicId}
                            >
                                <SelectTrigger
                                    id="new-chat-agent"
                                    className="w-full"
                                >
                                    <SelectValue placeholder="Pick one of your agents" />
                                </SelectTrigger>
                                <SelectContent>
                                    {agents.map((agent) => (
                                        <SelectItem
                                            key={agent.public_id}
                                            value={agent.public_id}
                                        >
                                            {agent.name} ·{' '}
                                            {AGENT_KIND_LABELS[agent.kind]}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        )}
                        <InputError message={errors.agent_public_id} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="new-chat-title">
                            Title{' '}
                            <span className="font-normal text-muted-foreground">
                                (optional)
                            </span>
                        </Label>
                        <Input
                            id="new-chat-title"
                            name="title"
                            maxLength={CHAT_TITLE_MAX_LENGTH}
                            placeholder="Defaults to your first message"
                        />
                        <InputError message={errors.title} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="new-chat-body">
                            First message{' '}
                            <span className="font-normal text-muted-foreground">
                                (optional)
                            </span>
                        </Label>
                        <Textarea
                            id="new-chat-body"
                            name="body"
                            rows={4}
                            placeholder="What do you want to talk about?"
                        />
                        <InputError message={errors.body} />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                            disabled={processing}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            disabled={processing || !selectedAgentPublicId}
                        >
                            {processing ? <Spinner /> : null}
                            Start chat
                        </Button>
                    </DialogFooter>
                </>
            )}
        </Form>
    );
}
