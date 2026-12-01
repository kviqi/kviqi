import { RelativeTime } from '@/components/relative-time';
import { Badge } from '@/components/ui/badge';

type TGitHubSettingsData = App.Actions.GitHub.Data.GitHubSettingsData;

export interface IGitHubTokenStatusProps {
    settings: TGitHubSettingsData;
}

/** Whether a token is saved, whose it is and when it was last checked. */
export function GitHubTokenStatus({ settings }: IGitHubTokenStatusProps) {
    if (settings.token_unreadable) {
        return (
            <>
                <Badge variant="destructive">Token unreadable</Badge>
                <span className="text-muted-foreground">
                    The saved token can't be read anymore. Save a new one.
                </span>
            </>
        );
    }

    if (!settings.has_token) {
        return (
            <>
                <Badge variant="outline">No token</Badge>
                <span className="text-muted-foreground">
                    Pull requests show without their status.
                </span>
            </>
        );
    }

    return (
        <>
            <Badge variant="secondary">Token saved</Badge>
            {settings.token_login ? (
                <span>
                    Belongs to{' '}
                    <span className="font-medium">{settings.token_login}</span>
                </span>
            ) : null}
            {settings.token_verified_at ? (
                <span className="text-muted-foreground">
                    · checked{' '}
                    <RelativeTime value={settings.token_verified_at} />
                </span>
            ) : null}
        </>
    );
}
