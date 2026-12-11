import { RelativeTime } from '@/components/relative-time';
import { Badge } from '@/components/ui/badge';

type TStackMailSettingsData =
    App.Actions.MailSettings.Data.StackMailSettingsData;

export interface IMailSettingsStatusProps {
    settings: TStackMailSettingsData;
}

/** Whether the workspace uses its own mail server or falls back to the shared sender. */
export function MailSettingsStatus({ settings }: IMailSettingsStatusProps) {
    if (settings.secret_unreadable) {
        return (
            <>
                <Badge variant="destructive">Secret unreadable</Badge>
                <span className="text-muted-foreground">
                    The saved password or API key can&apos;t be read anymore.
                    Save a new one to use your own sender again.
                </span>
            </>
        );
    }

    if (settings.configured && settings.is_usable) {
        const providerLabel =
            settings.provider === 'resend' ? 'Resend' : 'SMTP';

        return (
            <>
                <Badge variant="secondary">Using {providerLabel}</Badge>
                <span className="text-muted-foreground">
                    Sending as{' '}
                    <span className="font-medium text-foreground">
                        {settings.from_address}
                    </span>
                    {settings.verified_at ? (
                        <>
                            {' '}
                            · verified{' '}
                            <RelativeTime value={settings.verified_at} />
                        </>
                    ) : null}
                </span>
            </>
        );
    }

    if (settings.shared_mailer_available) {
        return (
            <>
                <Badge variant="outline">Shared sender</Badge>
                <span className="text-muted-foreground">
                    Routine emails use this server&apos;s shared sender.
                    {settings.shared_daily_limit !== null
                        ? ` ${settings.shared_sent_today} of ${settings.shared_daily_limit} used today.`
                        : ''}
                </span>
            </>
        );
    }

    return (
        <>
            <Badge variant="outline">Not configured</Badge>
            <span className="text-muted-foreground">
                No shared server mailer is set up. Add SMTP or Resend settings
                below so routines can send email.
            </span>
        </>
    );
}
