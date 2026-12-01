import { Form } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { SettingsCard, SettingsRow } from '@/components/settings/settings-card';
import TwoFactorRecoveryCodes from '@/components/two-factor-recovery-codes';
import TwoFactorSetupModal from '@/components/two-factor-setup-modal';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useTwoFactorAuth } from '@/hooks/use-two-factor-auth';
import { disable, enable } from '@/routes/two-factor';

export type Props = {
    canManageTwoFactor?: boolean;
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
};

export default function ManageTwoFactor(props: Props) {
    const requiresConfirmation = props.requiresConfirmation ?? false;
    const twoFactorEnabled = props.twoFactorEnabled ?? false;

    const {
        qrCodeSvg,
        hasSetupData,
        manualSetupKey,
        clearSetupData,
        clearTwoFactorAuthData,
        fetchSetupData,
        recoveryCodesList,
        fetchRecoveryCodes,
        errors,
    } = useTwoFactorAuth();
    const [showSetupModal, setShowSetupModal] = useState<boolean>(false);
    const prevTwoFactorEnabled = useRef(twoFactorEnabled);

    useEffect(() => {
        if (prevTwoFactorEnabled.current && !twoFactorEnabled) {
            clearTwoFactorAuthData();
        }

        prevTwoFactorEnabled.current = twoFactorEnabled;
    }, [twoFactorEnabled, clearTwoFactorAuthData]);

    if (!(props.canManageTwoFactor ?? false)) {
        return null;
    }

    return (
        <SettingsCard
            title="Two-factor authentication"
            description="Ask for a code from an authenticator app when you sign in."
        >
            <SettingsRow label="Status">
                <div className="flex flex-col items-start gap-3 sm:pt-1.5">
                    <p className="flex items-center gap-2 text-sm">
                        <Badge
                            variant={twoFactorEnabled ? 'default' : 'outline'}
                        >
                            {twoFactorEnabled ? 'On' : 'Off'}
                        </Badge>
                        <span className="text-muted-foreground">
                            {twoFactorEnabled
                                ? 'You enter a code from your authenticator app when you sign in.'
                                : 'You sign in with your password only.'}
                        </span>
                    </p>

                    {twoFactorEnabled ? (
                        <Form {...disable.form()}>
                            {({ processing }) => (
                                <Button
                                    variant="outline"
                                    type="submit"
                                    disabled={processing}
                                    className="min-h-11 sm:min-h-9"
                                >
                                    {processing ? <Spinner /> : null}
                                    Turn off two-factor
                                </Button>
                            )}
                        </Form>
                    ) : hasSetupData ? (
                        <Button
                            onClick={() => setShowSetupModal(true)}
                            className="min-h-11 sm:min-h-9"
                        >
                            <ShieldCheck />
                            Continue setup
                        </Button>
                    ) : (
                        <Form
                            {...enable.form()}
                            onSuccess={() => setShowSetupModal(true)}
                        >
                            {({ processing }) => (
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="min-h-11 sm:min-h-9"
                                >
                                    {processing ? <Spinner /> : null}
                                    Turn on two-factor
                                </Button>
                            )}
                        </Form>
                    )}
                </div>
            </SettingsRow>

            {twoFactorEnabled ? (
                <div className="border-t border-border/60 px-5 py-4">
                    <TwoFactorRecoveryCodes
                        recoveryCodesList={recoveryCodesList}
                        fetchRecoveryCodes={fetchRecoveryCodes}
                        errors={errors}
                    />
                </div>
            ) : null}

            <TwoFactorSetupModal
                isOpen={showSetupModal}
                onClose={() => setShowSetupModal(false)}
                requiresConfirmation={requiresConfirmation}
                twoFactorEnabled={twoFactorEnabled}
                qrCodeSvg={qrCodeSvg}
                manualSetupKey={manualSetupKey}
                clearSetupData={clearSetupData}
                fetchSetupData={fetchSetupData}
                errors={errors}
            />
        </SettingsCard>
    );
}
