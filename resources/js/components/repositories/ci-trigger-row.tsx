import { Copy, KeyRound } from 'lucide-react';
import { toast } from 'sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

export type TCiTriggerData =
    App.Actions.GitHubCiTrigger.Data.GitHubCiTriggerData;

export interface ICiTriggerRowProps {
    trigger: TCiTriggerData;
    onEdit(trigger: TCiTriggerData): void;
    onDelete(trigger: TCiTriggerData): void;
    onRotateSecret(trigger: TCiTriggerData): void;
}

export function CiTriggerRow({
    trigger,
    onEdit,
    onDelete,
    onRotateSecret,
}: ICiTriggerRowProps) {
    const copyWebhookUrl = async (): Promise<void> => {
        try {
            await navigator.clipboard.writeText(trigger.webhook_url);
            toast.success('Webhook URL copied');
        } catch {
            toast.error('Could not copy webhook URL');
        }
    };

    return (
        <li className="flex flex-col gap-3 p-3 sm:flex-row sm:items-center sm:justify-between">
            <div className="min-w-0 space-y-1">
                <div className="flex flex-wrap items-center gap-2">
                    <span className="truncate text-sm font-medium">
                        {trigger.repository_name}
                    </span>
                    <Badge variant="secondary">{trigger.branch}</Badge>
                    <Badge variant="outline">
                        {trigger.workflow_name ?? 'Any workflow'}
                    </Badge>
                    <Badge variant={trigger.enabled ? 'default' : 'outline'}>
                        {trigger.enabled ? 'Active' : 'Paused'}
                    </Badge>
                </div>
                <p className="text-xs text-muted-foreground">
                    Creates bug in {trigger.container_name} · assigns{' '}
                    {trigger.agent_avatar_emoji
                        ? `${trigger.agent_avatar_emoji} `
                        : ''}
                    {trigger.agent_name} · max {trigger.max_runs_per_hour}/hr
                </p>
            </div>
            <div className="flex shrink-0 flex-wrap gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={copyWebhookUrl}
                >
                    <Copy className="size-3.5" />
                    Webhook URL
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => onRotateSecret(trigger)}
                >
                    <KeyRound className="size-3.5" />
                    Rotate secret
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => onEdit(trigger)}
                >
                    Edit
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => onDelete(trigger)}
                >
                    Delete
                </Button>
            </div>
        </li>
    );
}
