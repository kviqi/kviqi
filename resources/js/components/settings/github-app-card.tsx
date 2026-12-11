import { router } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { GitHubAppCreateForm } from '@/components/settings/github-app-create-form';
import { SettingsCard, SettingsRow } from '@/components/settings/settings-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { destroy as destroyGitHubApp } from '@/routes/github-settings/app';

type TGitHubAppData = App.Actions.GitHub.Data.GitHubAppData;

const DESCRIPTION =
    'Shared agents push code and open pull requests as this app, so everyone can see an agent made them. Personal agents keep using their owner’s own GitHub login.';

export interface IGitHubAppCardProps {
    /** `null` when the stack has no app. */
    app: TGitHubAppData | null;
}

/** The stack's kviqi GitHub App: make it on GitHub, install it, or disconnect it. */
/** Stands in while GitHub is asked where the app is installed. */
export function GitHubAppCardSkeleton() {
    return (
        <SettingsCard title="kviqi GitHub App" description={DESCRIPTION}>
            <div className="space-y-2 px-5 pb-4">
                <Skeleton className="h-5 w-48" />
                <Skeleton className="h-5 w-64" />
            </div>
        </SettingsCard>
    );
}

export function GitHubAppCard({ app }: IGitHubAppCardProps) {
    return app === null ? (
        <GitHubAppCreateForm description={DESCRIPTION} />
    ) : (
        <ConnectedGitHubApp app={app} />
    );
}

interface IConnectedGitHubAppProps {
    app: TGitHubAppData;
}

function ConnectedGitHubApp({ app }: IConnectedGitHubAppProps) {
    const [isDisconnectOpen, setIsDisconnectOpen] = useState(false);
    const [isDisconnecting, setIsDisconnecting] = useState(false);

    const handleDisconnect = (): void => {
        setIsDisconnecting(true);

        router.delete(destroyGitHubApp.url(), {
            preserveScroll: true,
            onSuccess: () => setIsDisconnectOpen(false),
            onError: () => toast.error('Could not disconnect the app'),
            onFinish: () => setIsDisconnecting(false),
        });
    };

    return (
        <>
            <SettingsCard title="kviqi GitHub App" description={DESCRIPTION}>
                <SettingsRow label="App">
                    <p className="flex flex-wrap items-center gap-2 text-sm sm:min-h-[38px]">
                        {app.key_unreadable ? (
                            <Badge variant="destructive">Key unreadable</Badge>
                        ) : (
                            <Badge variant="secondary">Connected</Badge>
                        )}
                        <a
                            href={app.html_url}
                            target="_blank"
                            rel="noreferrer"
                            className="font-medium underline-offset-4 hover:underline"
                        >
                            {app.name}
                        </a>
                        <span className="text-muted-foreground">
                            · commits as {app.bot_name}
                        </span>
                    </p>
                    {app.key_unreadable ? (
                        <p className="mt-1 text-sm text-muted-foreground">
                            The app’s key can’t be read anymore. Disconnect it
                            and create it again.
                        </p>
                    ) : null}
                </SettingsRow>

                <SettingsRow label="Installed on">
                    <InstallationList app={app} />
                </SettingsRow>

                <div className="flex flex-wrap items-center justify-end gap-2 border-t px-5 py-3">
                    <Button
                        type="button"
                        variant="ghost"
                        className="text-destructive-foreground hover:bg-destructive/10 hover:text-destructive-foreground"
                        onClick={() => setIsDisconnectOpen(true)}
                    >
                        Disconnect
                    </Button>
                    <Button asChild variant="outline">
                        <a
                            href={app.install_url}
                            target="_blank"
                            rel="noreferrer"
                        >
                            Install on repositories
                            <ExternalLink />
                        </a>
                    </Button>
                </div>
            </SettingsCard>

            <ConfirmDestructiveDialog
                open={isDisconnectOpen}
                title="Disconnect the GitHub App?"
                description="Shared agents go back to their machine’s own GitHub login. The app stays on GitHub until you delete it there."
                confirmLabel="Disconnect"
                isProcessing={isDisconnecting}
                onOpenChange={setIsDisconnectOpen}
                onConfirm={handleDisconnect}
            />
        </>
    );
}

function InstallationList({ app }: IConnectedGitHubAppProps) {
    if (app.installations === null) {
        return (
            <p className="text-sm text-muted-foreground sm:leading-[38px]">
                GitHub couldn’t be reached. Try again later.
            </p>
        );
    }

    if (app.installations.length === 0) {
        return (
            <p className="text-sm text-muted-foreground sm:leading-[38px]">
                Nowhere yet. Install it on the repositories shared agents work
                on. Until then their runs stop with a note saying so.
            </p>
        );
    }

    return (
        <ul className="space-y-1 text-sm sm:pt-2.5">
            {app.installations.map((installation) => (
                <li key={installation.account}>
                    <span className="font-medium">{installation.account}</span>{' '}
                    <span className="text-muted-foreground">
                        ·{' '}
                        {installation.repository_selection === 'all'
                            ? 'all repositories'
                            : 'selected repositories'}
                    </span>
                    {installation.html_url ? (
                        <>
                            {' '}
                            <a
                                href={installation.html_url}
                                target="_blank"
                                rel="noreferrer"
                                className="text-muted-foreground underline underline-offset-4 hover:text-foreground"
                            >
                                Change
                            </a>
                        </>
                    ) : null}
                </li>
            ))}
        </ul>
    );
}
