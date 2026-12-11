import type { Page } from '@inertiajs/core';
import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { SettingsCard, SettingsRow } from '@/components/settings/settings-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { start as startGitHubApp } from '@/routes/github-settings/app';

type TGitHubAppManifestData = App.Actions.GitHub.Data.GitHubAppManifestData;

export interface IGitHubAppCreateFormProps {
    description: string;
}

/**
 * Posts the manifest to GitHub, which needs a real form post, not a visit.
 * GitHub sends the admin back to kviqi once the app is made.
 */
function postManifestToGitHub(manifest: TGitHubAppManifestData): void {
    const form = document.createElement('form');
    form.method = 'post';
    form.action = manifest.url;

    const field = document.createElement('input');
    field.type = 'hidden';
    field.name = 'manifest';
    field.value = manifest.manifest;

    form.append(field);
    document.body.append(form);
    form.submit();
}

/** Names the app and where it's made, then hands over to GitHub to make it. */
export function GitHubAppCreateForm({
    description,
}: IGitHubAppCreateFormProps) {
    return (
        <Form
            {...startGitHubApp.form()}
            options={{ preserveScroll: true }}
            onSuccess={(page: Page) => {
                const manifest = (
                    page.flash as {
                        github_app_manifest?: TGitHubAppManifestData;
                    }
                ).github_app_manifest;

                if (manifest) {
                    postManifestToGitHub(manifest);
                }
            }}
        >
            {({ processing, errors }) => (
                <SettingsCard
                    as="div"
                    title="kviqi GitHub App"
                    description={description}
                >
                    <SettingsRow label="Status">
                        <p className="flex flex-wrap items-center gap-2 text-sm sm:min-h-[38px]">
                            <Badge variant="outline">No app</Badge>
                            <span className="text-muted-foreground">
                                Shared agents use their machine’s GitHub login.
                            </span>
                        </p>
                    </SettingsRow>

                    <SettingsRow
                        label="App name"
                        hint="Its bot shows as this name on GitHub"
                        htmlFor="github-app-name"
                    >
                        <Input
                            id="github-app-name"
                            name="name"
                            required
                            maxLength={34}
                            defaultValue="kviqi agent"
                            aria-invalid={errors.name ? true : undefined}
                        />
                        <InputError className="mt-1.5" message={errors.name} />
                    </SettingsRow>

                    <SettingsRow
                        label="Organization"
                        hint="Where your repositories live. Leave empty for your own account"
                        htmlFor="github-app-organization"
                    >
                        <Input
                            id="github-app-organization"
                            name="organization"
                            autoComplete="off"
                            placeholder="acme"
                            aria-invalid={
                                errors.organization ? true : undefined
                            }
                        />
                        <InputError
                            className="mt-1.5"
                            message={errors.organization}
                        />
                    </SettingsRow>

                    <div className="flex items-center justify-end gap-2 border-t px-5 py-3">
                        <Button type="submit" disabled={processing}>
                            {processing ? <Spinner /> : null}
                            Create on GitHub
                        </Button>
                    </div>
                </SettingsCard>
            )}
        </Form>
    );
}
