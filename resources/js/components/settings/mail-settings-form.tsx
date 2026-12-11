import { Form, router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import InputError from '@/components/input-error';
import { MailSettingsStatus } from '@/components/settings/mail-settings-status';
import { SettingsCard, SettingsRow } from '@/components/settings/settings-card';
import { SettingsSaveFooter } from '@/components/settings/settings-save-footer';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import {
    destroy as destroyMailSettings,
    test as sendTestMail,
    update as updateMailSettings,
} from '@/routes/mail-settings';

type TMailProvider = App.Enums.MailProvider;
type TStackMailSettingsData =
    App.Actions.MailSettings.Data.StackMailSettingsData;

const AUTO_SCHEME = 'auto';

export interface IMailSettingsFormProps {
    settings: TStackMailSettingsData;
}

export function MailSettingsForm({ settings }: IMailSettingsFormProps) {
    const initialProvider: TMailProvider = settings.provider ?? 'smtp';
    const initialScheme = settings.scheme ?? AUTO_SCHEME;

    const [provider, setProvider] = useState<TMailProvider>(initialProvider);
    const [scheme, setScheme] = useState<string>(initialScheme);
    const [isRemoveOpen, setIsRemoveOpen] = useState(false);
    const [isRemoving, setIsRemoving] = useState(false);
    const [isTesting, setIsTesting] = useState(false);
    const [testError, setTestError] = useState<string | undefined>(undefined);

    const hasChangedChoices =
        provider !== initialProvider || scheme !== initialScheme;
    const keepingExistingSecret =
        settings.has_secret && settings.provider === provider;

    const handleRemove = (): void => {
        setIsRemoving(true);
        setTestError(undefined);

        router.delete(destroyMailSettings.url(), {
            preserveScroll: true,
            onSuccess: () => setIsRemoveOpen(false),
            onError: () => toast.error('Could not remove mail settings'),
            onFinish: () => setIsRemoving(false),
        });
    };

    const handleSendTest = (): void => {
        setIsTesting(true);
        setTestError(undefined);

        router.post(
            sendTestMail.url(),
            {},
            {
                preserveScroll: true,
                onError: (errors) => {
                    setTestError(
                        errors.test ??
                            errors.host ??
                            'Could not send the test email.',
                    );
                },
                onFinish: () => setIsTesting(false),
            },
        );
    };

    const discardChoices = (): void => {
        setProvider(initialProvider);
        setScheme(initialScheme);
        setTestError(undefined);
    };

    return (
        <>
            <Form
                {...updateMailSettings.form()}
                options={{ preserveScroll: true }}
                disableWhileProcessing
                resetOnSuccess={['secret']}
                setDefaultsOnSuccess
                onStart={() => setTestError(undefined)}
            >
                {({
                    processing,
                    errors,
                    isDirty,
                    recentlySuccessful,
                    reset,
                }) => {
                    const formDirty = isDirty || hasChangedChoices;

                    return (
                        <SettingsCard
                            as="div"
                            title="Routine email sender"
                            description="Used for routine emails across this workspace. Passwords and API keys are encrypted and never shown again or exposed to agents."
                        >
                            <input
                                type="hidden"
                                name="provider"
                                value={provider}
                            />
                            {provider === 'smtp' ? (
                                <input
                                    type="hidden"
                                    name="scheme"
                                    value={scheme === AUTO_SCHEME ? '' : scheme}
                                />
                            ) : null}

                            <SettingsRow label="Status">
                                <p className="flex flex-wrap items-center gap-2 text-sm sm:min-h-[38px]">
                                    <MailSettingsStatus settings={settings} />
                                </p>
                                <InputError
                                    className="mt-1.5"
                                    message={testError}
                                />
                            </SettingsRow>

                            <SettingsRow
                                label="Provider"
                                htmlFor="mail-provider"
                            >
                                <Select
                                    value={provider}
                                    onValueChange={(value) =>
                                        setProvider(value as TMailProvider)
                                    }
                                >
                                    <SelectTrigger
                                        id="mail-provider"
                                        className="h-11 w-full rounded-lg sm:h-[38px]"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="smtp">
                                            SMTP
                                        </SelectItem>
                                        <SelectItem value="resend">
                                            Resend
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError
                                    className="mt-1.5"
                                    message={errors.provider}
                                />
                            </SettingsRow>

                            <SettingsRow
                                label="From address"
                                hint="Must be verified with your SMTP server or Resend domain"
                                htmlFor="mail-from-address"
                            >
                                <Input
                                    id="mail-from-address"
                                    name="from_address"
                                    type="email"
                                    required
                                    defaultValue={settings.from_address ?? ''}
                                    placeholder="routines@example.com"
                                    aria-invalid={
                                        errors.from_address ? true : undefined
                                    }
                                />
                                <InputError
                                    className="mt-1.5"
                                    message={errors.from_address}
                                />
                            </SettingsRow>

                            <SettingsRow
                                label="From name"
                                hint="Optional; defaults to kviqi"
                                htmlFor="mail-from-name"
                            >
                                <Input
                                    id="mail-from-name"
                                    name="from_name"
                                    type="text"
                                    defaultValue={settings.from_name ?? ''}
                                    placeholder="Acme Routines"
                                    aria-invalid={
                                        errors.from_name ? true : undefined
                                    }
                                />
                                <InputError
                                    className="mt-1.5"
                                    message={errors.from_name}
                                />
                            </SettingsRow>

                            {provider === 'smtp' ? (
                                <>
                                    <SettingsRow
                                        label="SMTP host"
                                        htmlFor="mail-host"
                                    >
                                        <Input
                                            id="mail-host"
                                            name="host"
                                            type="text"
                                            required
                                            defaultValue={settings.host ?? ''}
                                            placeholder="smtp.example.com"
                                            aria-invalid={
                                                errors.host ? true : undefined
                                            }
                                        />
                                        <InputError
                                            className="mt-1.5"
                                            message={errors.host}
                                        />
                                    </SettingsRow>

                                    <SettingsRow
                                        label="Port"
                                        hint="Usually 587 (STARTTLS) or 465 (TLS)"
                                        htmlFor="mail-port"
                                    >
                                        <Input
                                            id="mail-port"
                                            name="port"
                                            type="number"
                                            min={1}
                                            max={65535}
                                            required
                                            defaultValue={settings.port ?? 587}
                                            aria-invalid={
                                                errors.port ? true : undefined
                                            }
                                        />
                                        <InputError
                                            className="mt-1.5"
                                            message={errors.port}
                                        />
                                    </SettingsRow>

                                    <SettingsRow
                                        label="Encryption"
                                        htmlFor="mail-scheme"
                                    >
                                        <Select
                                            value={scheme}
                                            onValueChange={setScheme}
                                        >
                                            <SelectTrigger
                                                id="mail-scheme"
                                                className="h-11 w-full rounded-lg sm:h-[38px]"
                                            >
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value={AUTO_SCHEME}>
                                                    Auto (TLS on 465, STARTTLS
                                                    otherwise)
                                                </SelectItem>
                                                <SelectItem value="smtps">
                                                    TLS (smtps)
                                                </SelectItem>
                                                <SelectItem value="smtp">
                                                    STARTTLS / Plain (smtp)
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <InputError
                                            className="mt-1.5"
                                            message={errors.scheme}
                                        />
                                    </SettingsRow>

                                    <SettingsRow
                                        label="Username"
                                        hint="Optional for IP-authenticated relays"
                                        htmlFor="mail-username"
                                    >
                                        <Input
                                            id="mail-username"
                                            name="username"
                                            type="text"
                                            autoComplete="off"
                                            defaultValue={
                                                settings.username ?? ''
                                            }
                                            placeholder="mailer@example.com"
                                            aria-invalid={
                                                errors.username
                                                    ? true
                                                    : undefined
                                            }
                                        />
                                        <InputError
                                            className="mt-1.5"
                                            message={errors.username}
                                        />
                                    </SettingsRow>
                                </>
                            ) : null}

                            <SettingsRow
                                label={
                                    provider === 'resend'
                                        ? 'API key'
                                        : 'Password'
                                }
                                hint="Never shown again after you save"
                                htmlFor="mail-secret"
                            >
                                <Input
                                    id="mail-secret"
                                    name="secret"
                                    type="password"
                                    autoComplete="off"
                                    required={
                                        provider === 'resend' &&
                                        !keepingExistingSecret
                                    }
                                    aria-invalid={
                                        errors.secret ? true : undefined
                                    }
                                    placeholder={
                                        keepingExistingSecret
                                            ? 'Saved. Leave blank to keep, or enter a new one to replace'
                                            : provider === 'resend'
                                              ? 're_…'
                                              : 'SMTP password (optional if not required)'
                                    }
                                />
                                <InputError
                                    className="mt-1.5"
                                    message={errors.secret}
                                />
                            </SettingsRow>

                            <SettingsSaveFooter
                                isDirty={formDirty}
                                processing={processing}
                                recentlySuccessful={recentlySuccessful}
                                onDiscard={() => {
                                    reset();
                                    discardChoices();
                                }}
                                extra={
                                    <>
                                        {settings.configured ? (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                className="text-destructive-foreground hover:bg-destructive/10 hover:text-destructive-foreground"
                                                onClick={() =>
                                                    setIsRemoveOpen(true)
                                                }
                                            >
                                                Remove
                                            </Button>
                                        ) : null}
                                        {settings.is_usable ? (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                disabled={
                                                    formDirty ||
                                                    processing ||
                                                    isTesting
                                                }
                                                onClick={handleSendTest}
                                            >
                                                {isTesting ? <Spinner /> : null}
                                                Send test email
                                            </Button>
                                        ) : null}
                                    </>
                                }
                            />
                        </SettingsCard>
                    );
                }}
            </Form>

            <ConfirmDestructiveDialog
                open={isRemoveOpen}
                title="Remove workspace mail settings?"
                description={
                    settings.shared_mailer_available
                        ? 'Routine emails will fall back to this server’s shared sender.'
                        : 'No shared server mailer is set up, so routine emails will stop sending until new mail settings are saved.'
                }
                confirmLabel="Remove mail settings"
                isProcessing={isRemoving}
                onOpenChange={setIsRemoveOpen}
                onConfirm={handleRemove}
            />
        </>
    );
}
