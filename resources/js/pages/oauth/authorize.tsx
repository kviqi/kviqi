import { Head } from '@inertiajs/react';
import { ShieldAlertIcon } from 'lucide-react';
import { useState } from 'react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { approve, deny } from '@/routes/passport/authorizations';

type TOAuthConsentData = App.Actions.McpConnection.Data.OAuthConsentData;

export interface IOAuthAuthorizePageProps {
    consent: TOAuthConsentData;
}

/**
 * An AI app asking to use kviqi as you. Both buttons post a plain form, not an
 * Inertia visit, because Passport answers by sending the browser back to the
 * app's own site.
 */
export default function OAuthAuthorize({ consent }: IOAuthAuthorizePageProps) {
    const [decision, setDecision] = useState<'approve' | 'deny' | null>(null);

    const hiddenFields = (
        <>
            <input type="hidden" name="_token" value={consent.csrf_token} />
            <input type="hidden" name="state" value={consent.state ?? ''} />
            <input type="hidden" name="client_id" value={consent.client_id} />
            <input type="hidden" name="auth_token" value={consent.auth_token} />
        </>
    );

    return (
        <>
            <Head title="Connect an AI app" />

            <div className="flex flex-col gap-6">
                <div className="flex flex-col items-center gap-1 rounded-lg border p-4 text-center">
                    <p className="text-sm text-muted-foreground">
                        The app, as it named itself
                    </p>
                    <p className="max-w-full text-lg font-semibold break-all">
                        {consent.client_name}
                    </p>
                    {consent.redirect_host !== null ? (
                        <p className="max-w-full text-sm break-all text-muted-foreground">
                            You go back to{' '}
                            <span className="font-mono text-foreground">
                                {consent.redirect_host}
                            </span>
                        </p>
                    ) : null}
                </div>

                <Alert>
                    <ShieldAlertIcon />
                    <AlertDescription>
                        Approving lets this app read and change anything you can
                        in kviqi, as you, until you disconnect it under Settings
                        → Connect your AI. Only approve an app you are
                        connecting yourself.
                    </AlertDescription>
                </Alert>

                <div className="flex flex-col gap-3">
                    <form
                        {...approve.form()}
                        onSubmit={() => setDecision('approve')}
                    >
                        {hiddenFields}
                        <Button
                            type="submit"
                            className="w-full"
                            disabled={decision !== null}
                        >
                            {decision === 'approve' && <Spinner />}
                            Approve
                        </Button>
                    </form>

                    <form {...deny.form()} onSubmit={() => setDecision('deny')}>
                        {hiddenFields}
                        <Button
                            type="submit"
                            variant="outline"
                            className="w-full"
                            disabled={decision !== null}
                        >
                            {decision === 'deny' && <Spinner />}
                            Deny
                        </Button>
                    </form>
                </div>
            </div>
        </>
    );
}

OAuthAuthorize.layout = {
    title: 'Connect an AI app',
    description: 'An app wants to use kviqi as you.',
};
