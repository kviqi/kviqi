import type { Page } from '@inertiajs/core';
import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import type { TCiTriggerData } from '@/components/repositories/ci-trigger-row';
import type { TWebhookSecretData } from '@/components/repositories/webhook-secret-dialog';
import { destroy as destroyCiTrigger } from '@/routes/github-ci-triggers';
import { rotate as rotateWebhookSecret } from '@/routes/repositories/webhook-secret';

export interface ICiTriggerConfirmDialogsProps {
    deletingTrigger: TCiTriggerData | null;
    rotatingTrigger: TCiTriggerData | null;
    onCloseDelete(): void;
    onCloseRotate(): void;
    onSecretRotated(secret: TWebhookSecretData): void;
}

export function CiTriggerConfirmDialogs({
    deletingTrigger,
    rotatingTrigger,
    onCloseDelete,
    onCloseRotate,
    onSecretRotated,
}: ICiTriggerConfirmDialogsProps) {
    const [isWorking, setIsWorking] = useState(false);

    const handleDelete = (): void => {
        if (!deletingTrigger) {
            return;
        }

        setIsWorking(true);
        router.delete(destroyCiTrigger.url(deletingTrigger.public_id), {
            preserveScroll: true,
            onSuccess: onCloseDelete,
            onError: () => toast.error('Could not remove CI trigger'),
            onFinish: () => setIsWorking(false),
        });
    };

    const handleRotate = (): void => {
        if (!rotatingTrigger) {
            return;
        }

        setIsWorking(true);
        router.post(
            rotateWebhookSecret.url(rotatingTrigger.repository_public_id),
            {},
            {
                preserveScroll: true,
                onSuccess: (page: Page) => {
                    onCloseRotate();
                    const flashed = (
                        page.flash as {
                            github_webhook_secret?: TWebhookSecretData;
                        }
                    ).github_webhook_secret;

                    if (flashed) {
                        onSecretRotated(flashed);
                    }
                },
                onError: () => toast.error('Could not rotate webhook secret'),
                onFinish: () => setIsWorking(false),
            },
        );
    };

    return (
        <>
            <ConfirmDestructiveDialog
                open={deletingTrigger !== null}
                title="Remove CI failure trigger?"
                description="CI failures on this branch will no longer start runs, and its delivery log will be removed. This cannot be undone."
                confirmLabel="Remove trigger"
                isProcessing={isWorking}
                onOpenChange={(open) => {
                    if (!open) {
                        onCloseDelete();
                    }
                }}
                onConfirm={handleDelete}
            />

            <ConfirmDestructiveDialog
                open={rotatingTrigger !== null}
                title="Rotate webhook secret?"
                description="The current secret will stop working immediately until you paste the new secret into GitHub's webhook settings."
                confirmLabel="Rotate secret"
                isProcessing={isWorking}
                onOpenChange={(open) => {
                    if (!open) {
                        onCloseRotate();
                    }
                }}
                onConfirm={handleRotate}
            />
        </>
    );
}
