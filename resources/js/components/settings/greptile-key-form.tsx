import { Form, router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import InputError from '@/components/input-error';
import { RelativeTime } from '@/components/relative-time';
import { SettingsCard, SettingsRow } from '@/components/settings/settings-card';
import { SettingsSaveFooter } from '@/components/settings/settings-save-footer';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    destroy as destroyGreptileKey,
    update as updateGreptileKey,
} from '@/routes/greptile-settings';

type TGreptileSettingsData = App.Actions.Greptile.Data.GreptileSettingsData;

export interface IGreptileKeyFormProps {
    settings: TGreptileSettingsData;
}

/** Whether a Greptile key is saved and when it was last checked. */
function GreptileKeyStatus({ settings }: IGreptileKeyFormProps) {
    if (settings.api_key_unreadable) {
        return (
            <>
                <Badge variant="destructive">Key unreadable</Badge>
                <span className="text-muted-foreground">
                    The saved key can't be read anymore. Save a new one.
                </span>
            </>
        );
    }

    if (!settings.has_api_key) {
        return (
            <>
                <Badge variant="outline">No key</Badge>
                <span className="text-muted-foreground">
                    Pull requests show without Greptile's reviews.
                </span>
            </>
        );
    }

    return (
        <>
            <Badge variant="secondary">Key saved</Badge>
            {settings.api_key_verified_at ? (
                <span className="text-muted-foreground">
                    Checked{' '}
                    <RelativeTime value={settings.api_key_verified_at} />
                </span>
            ) : null}
        </>
    );
}

/** The stack's Greptile API key, used to show Greptile's reviews on pull requests and to review with Greptile. */
export function GreptileKeyForm({ settings }: IGreptileKeyFormProps) {
    const [isRemoveOpen, setIsRemoveOpen] = useState(false);
    const [isRemoving, setIsRemoving] = useState(false);

    const handleRemove = (): void => {
        setIsRemoving(true);

        router.delete(destroyGreptileKey.url(), {
            preserveScroll: true,
            onSuccess: () => setIsRemoveOpen(false),
            onError: () => toast.error('Could not remove the key'),
            onFinish: () => setIsRemoving(false),
        });
    };

    return (
        <>
            <Form
                {...updateGreptileKey.form()}
                options={{ preserveScroll: true }}
                disableWhileProcessing
                resetOnSuccess
            >
                {({
                    processing,
                    errors,
                    isDirty,
                    recentlySuccessful,
                    reset,
                }) => (
                    <SettingsCard
                        as="div"
                        title="Greptile"
                        description="Show Greptile's newest review on each pull request, and let shared code review agents review with Greptile: saving a key adds a Greptile machine for them. The key is checked with Greptile when you save, and never shown again."
                    >
                        <SettingsRow label="Status">
                            <p className="flex flex-wrap items-center gap-2 text-sm sm:min-h-[38px]">
                                <GreptileKeyStatus settings={settings} />
                            </p>
                        </SettingsRow>

                        <SettingsRow
                            label="API key"
                            hint="Greptile → Settings → API Keys"
                            htmlFor="greptile-api-key"
                        >
                            <Input
                                id="greptile-api-key"
                                name="api_key"
                                type="password"
                                autoComplete="off"
                                required
                                aria-invalid={errors.api_key ? true : undefined}
                                placeholder={
                                    settings.has_api_key
                                        ? 'Key saved. Paste a new one to replace it'
                                        : 'Greptile API key'
                                }
                            />
                            <InputError
                                className="mt-1.5"
                                message={errors.api_key}
                            />
                        </SettingsRow>

                        <SettingsSaveFooter
                            isDirty={isDirty}
                            processing={processing}
                            recentlySuccessful={recentlySuccessful}
                            onDiscard={() => reset()}
                            saveLabel="Save key"
                            extra={
                                settings.has_api_key ? (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        className="text-destructive-foreground hover:bg-destructive/10 hover:text-destructive-foreground"
                                        onClick={() => setIsRemoveOpen(true)}
                                    >
                                        Remove key
                                    </Button>
                                ) : null
                            }
                        />
                    </SettingsCard>
                )}
            </Form>

            <ConfirmDestructiveDialog
                open={isRemoveOpen}
                title="Remove the Greptile key?"
                description="Pull requests on tasks stay, but stop showing Greptile's reviews until a new key is saved."
                confirmLabel="Remove key"
                isProcessing={isRemoving}
                onOpenChange={setIsRemoveOpen}
                onConfirm={handleRemove}
            />
        </>
    );
}
