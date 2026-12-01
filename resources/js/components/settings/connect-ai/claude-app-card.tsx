import { CopyField } from '@/components/copy-field';
import { SettingsCard } from '@/components/settings/settings-card';

export interface IClaudeAppCardProps {
    serverUrl: string;
}

/** How to add kviqi as a connector in the Claude apps, which sign in with OAuth. */
export function ClaudeAppCard({ serverUrl }: IClaudeAppCardProps) {
    return (
        <SettingsCard
            title="Claude, ChatGPT and other AI apps"
            description="Add kviqi as a connector. The app sends you here to sign in and approve it, and then it can do what you can do in kviqi."
        >
            <div className="grid gap-4 px-5 pb-5">
                <CopyField label="Server URL" value={serverUrl} />

                <ol className="list-decimal space-y-1.5 pl-5 text-[13.5px] text-muted-foreground">
                    <li>
                        In Claude, open{' '}
                        <span className="font-medium text-foreground">
                            Settings → Connectors
                        </span>{' '}
                        and choose{' '}
                        <span className="font-medium text-foreground">
                            Add custom connector
                        </span>
                        .
                    </li>
                    <li>Name it kviqi and paste the server URL.</li>
                    <li>
                        Choose Connect, sign in to kviqi if you are asked to,
                        and approve.
                    </li>
                </ol>

                <p className="text-[13px] text-muted-foreground">
                    Your AI asks before it deletes anything. Disconnect it below
                    at any time.
                </p>
            </div>
        </SettingsCard>
    );
}
