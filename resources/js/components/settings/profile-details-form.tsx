import { Form, Link, usePage } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import InputError from '@/components/input-error';
import { SettingsCard, SettingsRow } from '@/components/settings/settings-card';
import { SettingsSaveFooter } from '@/components/settings/settings-save-footer';
import { Input } from '@/components/ui/input';
import { send } from '@/routes/verification';
import type { Auth } from '@/types';

export interface IProfileDetailsFormProps {
    mustVerifyEmail: boolean;
    status?: string;
}

/** Your name and email, with Discard and Save. */
export function ProfileDetailsForm({
    mustVerifyEmail,
    status,
}: IProfileDetailsFormProps) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const isUnverified =
        mustVerifyEmail && auth.user.email_verified_at === null;

    return (
        <Form
            {...ProfileController.update.form()}
            options={{ preserveScroll: true }}
            setDefaultsOnSuccess
        >
            {({ processing, errors, isDirty, recentlySuccessful, reset }) => (
                <SettingsCard
                    as="div"
                    title="Your details"
                    description="People and agents see this name in chats and on tasks."
                >
                    <SettingsRow label="Name" htmlFor="name">
                        <Input
                            id="name"
                            defaultValue={auth.user.name}
                            name="name"
                            required
                            autoComplete="name"
                            placeholder="Full name"
                            aria-invalid={errors.name ? true : undefined}
                        />
                        <InputError className="mt-1.5" message={errors.name} />
                    </SettingsRow>

                    <SettingsRow
                        label="Email address"
                        hint="Used to sign in"
                        htmlFor="email"
                    >
                        <Input
                            id="email"
                            type="email"
                            defaultValue={auth.user.email}
                            name="email"
                            required
                            autoComplete="username"
                            placeholder="Email address"
                            aria-invalid={errors.email ? true : undefined}
                        />
                        <InputError className="mt-1.5" message={errors.email} />

                        {isUnverified ? (
                            <p className="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-[13px] text-muted-foreground">
                                <span
                                    aria-hidden
                                    className="size-[7px] rounded-full bg-warning"
                                />
                                Not verified yet.
                                <Link
                                    href={send()}
                                    as="button"
                                    className="rounded-sm font-semibold text-primary outline-none hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                >
                                    Send the link again
                                </Link>
                            </p>
                        ) : null}

                        {status === 'verification-link-sent' ? (
                            <p className="mt-2 text-[13px] font-medium text-messages-done">
                                A new verification link is on its way to your
                                email.
                            </p>
                        ) : null}
                    </SettingsRow>

                    <SettingsSaveFooter
                        isDirty={isDirty}
                        processing={processing}
                        recentlySuccessful={recentlySuccessful}
                        onDiscard={() => reset()}
                        saveTestId="update-profile-button"
                    />
                </SettingsCard>
            )}
        </Form>
    );
}
