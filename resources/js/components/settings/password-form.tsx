import { Form } from '@inertiajs/react';
import { useRef } from 'react';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { SettingsCard, SettingsRow } from '@/components/settings/settings-card';
import { SettingsSaveFooter } from '@/components/settings/settings-save-footer';

export interface IPasswordFormProps {
    passwordRules: string;
}

/** Change your password: the current one, then the new one twice. */
export function PasswordForm({ passwordRules }: IPasswordFormProps) {
    const passwordInput = useRef<HTMLInputElement>(null);
    const currentPasswordInput = useRef<HTMLInputElement>(null);

    return (
        <Form
            {...SecurityController.update.form()}
            options={{ preserveScroll: true }}
            resetOnError={[
                'password',
                'password_confirmation',
                'current_password',
            ]}
            resetOnSuccess
            onError={(errors) => {
                if (errors.password) {
                    passwordInput.current?.focus();
                }

                if (errors.current_password) {
                    currentPasswordInput.current?.focus();
                }
            }}
        >
            {({ errors, processing, isDirty, recentlySuccessful, reset }) => (
                <SettingsCard
                    as="div"
                    title="Password"
                    description="Use a long, random password to keep your account safe."
                >
                    <SettingsRow
                        label="Current password"
                        htmlFor="current_password"
                    >
                        <PasswordInput
                            id="current_password"
                            ref={currentPasswordInput}
                            name="current_password"
                            autoComplete="current-password"
                            aria-invalid={
                                errors.current_password ? true : undefined
                            }
                        />
                        <InputError
                            className="mt-1.5"
                            message={errors.current_password}
                        />
                    </SettingsRow>

                    <SettingsRow label="New password" htmlFor="password">
                        <PasswordInput
                            id="password"
                            ref={passwordInput}
                            name="password"
                            autoComplete="new-password"
                            passwordrules={passwordRules}
                            aria-invalid={errors.password ? true : undefined}
                        />
                        <InputError
                            className="mt-1.5"
                            message={errors.password}
                        />
                    </SettingsRow>

                    <SettingsRow
                        label="Confirm password"
                        htmlFor="password_confirmation"
                    >
                        <PasswordInput
                            id="password_confirmation"
                            name="password_confirmation"
                            autoComplete="new-password"
                            passwordrules={passwordRules}
                            aria-invalid={
                                errors.password_confirmation ? true : undefined
                            }
                        />
                        <InputError
                            className="mt-1.5"
                            message={errors.password_confirmation}
                        />
                    </SettingsRow>

                    <SettingsSaveFooter
                        isDirty={isDirty}
                        processing={processing}
                        recentlySuccessful={recentlySuccessful}
                        onDiscard={() => reset()}
                        saveLabel="Change password"
                        saveTestId="update-password-button"
                    />
                </SettingsCard>
            )}
        </Form>
    );
}
