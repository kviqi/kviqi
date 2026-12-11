import { SettingsCard } from '@/components/settings/settings-card';

/**
 * Explains which GitHub login does what: the app, the read token and each
 * person's own `gh` login.
 */
export function GitHubSetupNotice() {
    return (
        <SettingsCard
            title="Who works as whom on GitHub"
            description="Each kind of work uses its own login."
        >
            <div className="space-y-2 px-5 pb-4 text-sm text-muted-foreground">
                <p>
                    <span className="font-medium text-foreground">
                        Shared agents
                    </span>{' '}
                    push branches, open pull requests and post reviews as the
                    kviqi GitHub App, with a token for one repository that lasts
                    an hour. Without an app they use their machine’s own{' '}
                    <code>gh</code> login.
                </p>
                <p>
                    <span className="font-medium text-foreground">
                        Personal agents
                    </span>{' '}
                    run on their owner’s machine and use that person’s own{' '}
                    <code>gh</code> login, so their pull requests are theirs.
                </p>
                <p>
                    <span className="font-medium text-foreground">
                        The read token
                    </span>{' '}
                    shows the status, reviews and checks of pull requests on
                    tasks. Create a fine-grained token with read-only access to
                    Metadata, Pull requests, Commit statuses and Actions, and
                    nothing else. The server never pushes code with it.
                </p>
            </div>
        </SettingsCard>
    );
}
