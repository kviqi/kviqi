import { Form, router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import InputError from '@/components/input-error';
import { GitHubTokenStatus } from '@/components/settings/github-token-status';
import { SettingsCard, SettingsRow } from '@/components/settings/settings-card';
import { SettingsSaveFooter } from '@/components/settings/settings-save-footer';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    destroy as destroyGitHubToken,
    update as updateGitHubToken,
} from '@/routes/github-settings';

type TGitHubSettingsData = App.Actions.GitHub.Data.GitHubSettingsData;

export interface IGitHubTokenFormProps {
    settings: TGitHubSettingsData;
}

export function GitHubTokenForm({ settings }: IGitHubTokenFormProps) {
    const [isRemoveOpen, setIsRemoveOpen] = useState(false);
    const [isRemoving, setIsRemoving] = useState(false);

    const handleRemove = (): void => {
        setIsRemoving(true);

        router.delete(destroyGitHubToken.url(), {
            preserveScroll: true,
            onSuccess: () => setIsRemoveOpen(false),
            onError: () => toast.error('Could not remove the token'),
            onFinish: () => setIsRemoving(false),
        });
    };

    return (
        <>
            <Form
                {...updateGitHubToken.form()}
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
                        title="Read token"
                        description="It is checked with GitHub when you save, and never shown again."
                    >
                        <SettingsRow label="Status">
                            <p className="flex flex-wrap items-center gap-2 text-sm sm:min-h-[38px]">
                                <GitHubTokenStatus settings={settings} />
                            </p>
                        </SettingsRow>

                        <SettingsRow
                            label="Token"
                            hint="Fine-grained, read-only"
                            htmlFor="github-token"
                        >
                            <Input
                                id="github-token"
                                name="token"
                                type="password"
                                autoComplete="off"
                                required
                                aria-invalid={errors.token ? true : undefined}
                                placeholder={
                                    settings.has_token
                                        ? 'Token saved. Paste a new one to replace it'
                                        : 'github_pat_…'
                                }
                            />
                            <InputError
                                className="mt-1.5"
                                message={errors.token}
                            />
                        </SettingsRow>

                        <SettingsSaveFooter
                            isDirty={isDirty}
                            processing={processing}
                            recentlySuccessful={recentlySuccessful}
                            onDiscard={() => reset()}
                            saveLabel="Save token"
                            extra={
                                settings.has_token ? (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        className="text-destructive-foreground hover:bg-destructive/10 hover:text-destructive-foreground"
                                        onClick={() => setIsRemoveOpen(true)}
                                    >
                                        Remove token
                                    </Button>
                                ) : null
                            }
                        />
                    </SettingsCard>
                )}
            </Form>

            <ConfirmDestructiveDialog
                open={isRemoveOpen}
                title="Remove the GitHub token?"
                description="Pull requests on tasks stay, but show “status unavailable” until a new token is saved."
                confirmLabel="Remove token"
                isProcessing={isRemoving}
                onOpenChange={setIsRemoveOpen}
                onConfirm={handleRemove}
            />
        </>
    );
}
