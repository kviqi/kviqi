import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { Button } from '@/components/ui/button';
import { formatRelativeTime } from '@/lib/format-relative-time';
import { destroy as destroyApiToken } from '@/routes/api-tokens';

type TApiTokenData = App.Actions.ApiToken.Data.ApiTokenData;

export interface IApiTokenListProps {
    apiTokens: TApiTokenData[];
}

/** Your personal API tokens, each with a way to delete it. */
export function ApiTokenList({ apiTokens }: IApiTokenListProps) {
    const [deleting, setDeleting] = useState<TApiTokenData | null>(null);
    const [isProcessing, setIsProcessing] = useState(false);

    if (apiTokens.length === 0) {
        return null;
    }

    const remove = (): void => {
        if (deleting === null) {
            return;
        }

        router.delete(destroyApiToken.url(deleting.id), {
            only: ['settings'],
            preserveScroll: true,
            onStart: () => setIsProcessing(true),
            onSuccess: () => {
                setDeleting(null);
                toast.success('Token deleted');
            },
            onError: () => toast.error('The token was not deleted'),
            onFinish: () => setIsProcessing(false),
        });
    };

    return (
        <>
            <div className="grid gap-1.5">
                <span className="text-[13px] leading-none font-semibold">
                    Your API tokens
                </span>
                <ul className="divide-y divide-border rounded-lg border">
                    {apiTokens.map((token) => (
                        <li
                            key={token.id}
                            className="flex min-h-11 items-center justify-between gap-4 px-3 py-2.5"
                        >
                            <div className="min-w-0 space-y-0.5">
                                <p className="truncate text-sm font-medium">
                                    {token.name}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {token.last_used_at !== null
                                        ? `Last used ${formatRelativeTime(token.last_used_at)}`
                                        : 'Not used yet'}
                                    {token.expires_at !== null &&
                                        ` · Expires ${formatRelativeTime(token.expires_at)}`}
                                </p>
                            </div>
                            <Button
                                variant="outline"
                                className="min-h-11 sm:min-h-9"
                                onClick={() => setDeleting(token)}
                            >
                                Delete
                            </Button>
                        </li>
                    ))}
                </ul>
            </div>

            <ConfirmDestructiveDialog
                open={deleting !== null}
                title={`Delete ${deleting?.name ?? 'this token'}?`}
                description="Anything using it, such as Claude Code or a script, stops working straight away. This cannot be undone."
                confirmLabel="Delete token"
                isProcessing={isProcessing}
                onOpenChange={(open) => {
                    if (!open) {
                        setDeleting(null);
                    }
                }}
                onConfirm={remove}
            />
        </>
    );
}
