import { SettingsCard } from '@/components/settings/settings-card';

/**
 * Explains what the stack's GitHub token is for, and what it is not for.
 */
export function GitHubSetupNotice() {
    return (
        <SettingsCard
            title="This is the personal setup"
            description="A GitHub App is the planned setup for a workplace."
        >
            <div className="space-y-2 px-5 pb-4 text-sm text-muted-foreground">
                <p>
                    kviqi uses one read-only token to show the status, reviews
                    and checks of pull requests on tasks. Create a fine-grained
                    token with read-only access to Metadata, Pull requests,
                    Commit statuses and Actions, and nothing else.
                </p>
                <p>
                    The server never pushes code. Pushing branches and opening
                    pull requests use each person's own <code>gh</code> login,
                    on the machine their agent runs on.
                </p>
            </div>
        </SettingsCard>
    );
}
