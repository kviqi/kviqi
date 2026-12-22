import { Copy } from 'lucide-react';
import { toast } from 'sonner';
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

export type TWebhookSecretData =
    App.Actions.GitHubIssueTrigger.Data.RepositoryWebhookSecretData;

export interface IWebhookSecretDialogProps {
    secret: TWebhookSecretData | null;
    onOpenChange(open: boolean): void;
}

export function WebhookSecretDialog({
    secret,
    onOpenChange,
}: IWebhookSecretDialogProps) {
    const copyValue = async (value: string, label: string): Promise<void> => {
        try {
            await navigator.clipboard.writeText(value);
            toast.success(`${label} copied`);
        } catch {
            toast.error(`Could not copy ${label.toLowerCase()}`);
        }
    };

    return (
        <Dialog open={secret !== null} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>GitHub webhook setup</DialogTitle>
                    <DialogDescription>
                        Copy the webhook secret now. For security, it will not
                        be shown again after you close this dialog.
                    </DialogDescription>
                </DialogHeader>

                {secret ? (
                    <div className="space-y-4">
                        <p className="text-sm text-muted-foreground">
                            In GitHub, open{' '}
                            <span className="font-medium text-foreground">
                                {secret.repository_name}
                            </span>{' '}
                            → Settings → Webhooks → Add webhook. Set Content
                            type to{' '}
                            <code className="rounded bg-muted px-1 py-0.5 text-xs">
                                application/json
                            </code>{' '}
                            and select the{' '}
                            <span className="font-medium text-foreground">
                                Issues
                            </span>{' '}
                            and/or{' '}
                            <span className="font-medium text-foreground">
                                Workflow runs
                            </span>{' '}
                            events.
                        </p>

                        <div className="grid gap-2">
                            <Label htmlFor="webhook-setup-url">
                                Payload URL
                            </Label>
                            <div className="flex gap-2">
                                <Input
                                    id="webhook-setup-url"
                                    value={secret.webhook_url}
                                    readOnly
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    aria-label="Copy payload URL"
                                    onClick={() =>
                                        copyValue(
                                            secret.webhook_url,
                                            'Payload URL',
                                        )
                                    }
                                >
                                    <Copy className="size-4" />
                                </Button>
                            </div>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="webhook-setup-secret">Secret</Label>
                            <div className="flex gap-2">
                                <Input
                                    id="webhook-setup-secret"
                                    value={secret.webhook_secret}
                                    readOnly
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    aria-label="Copy webhook secret"
                                    onClick={() =>
                                        copyValue(
                                            secret.webhook_secret,
                                            'Webhook secret',
                                        )
                                    }
                                >
                                    <Copy className="size-4" />
                                </Button>
                            </div>
                        </div>
                    </div>
                ) : null}

                <DialogFooter>
                    <Button type="button" onClick={() => onOpenChange(false)}>
                        Done
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
