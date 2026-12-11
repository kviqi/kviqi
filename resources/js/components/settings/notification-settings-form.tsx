import { Form } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { SettingsCard, SettingsRow } from '@/components/settings/settings-card';
import { SettingsSaveFooter } from '@/components/settings/settings-save-footer';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { update as updateNotificationSettings } from '@/routes/notifications-settings';

type TNotificationSettingsData =
    App.Actions.NotificationSettings.Data.NotificationSettingsData;
type TEmailNotificationMode = App.Enums.EmailNotificationMode;

const HOURS = Array.from({ length: 24 }, (_, hour) => ({
    value: String(hour),
    label: `${String(hour).padStart(2, '0')}:00`,
}));

export interface INotificationSettingsFormProps {
    settings: TNotificationSettingsData;
}

export function NotificationSettingsForm({
    settings,
}: INotificationSettingsFormProps) {
    const [assigned, setAssigned] = useState(settings.email_assigned);
    const [mentioned, setMentioned] = useState(settings.email_mentioned);
    const [replied, setReplied] = useState(settings.email_replied);
    const [agentWaiting, setAgentWaiting] = useState(
        settings.email_agent_waiting,
    );
    const [mode, setMode] = useState<TEmailNotificationMode>(
        settings.email_mode,
    );
    const [digestHour, setDigestHour] = useState(String(settings.digest_hour));
    const [digestTimezone, setDigestTimezone] = useState(
        settings.digest_timezone,
    );

    const hasChangedChoices =
        assigned !== settings.email_assigned ||
        mentioned !== settings.email_mentioned ||
        replied !== settings.email_replied ||
        agentWaiting !== settings.email_agent_waiting ||
        mode !== settings.email_mode ||
        Number(digestHour) !== settings.digest_hour ||
        digestTimezone !== settings.digest_timezone;

    const anyEnabled = assigned || mentioned || replied || agentWaiting;

    const discardChoices = (): void => {
        setAssigned(settings.email_assigned);
        setMentioned(settings.email_mentioned);
        setReplied(settings.email_replied);
        setAgentWaiting(settings.email_agent_waiting);
        setMode(settings.email_mode);
        setDigestHour(String(settings.digest_hour));
        setDigestTimezone(settings.digest_timezone);
    };

    const detectTimezone = (): void => {
        const detected = Intl.DateTimeFormat().resolvedOptions().timeZone;

        if (detected) {
            setDigestTimezone(detected);
        }
    };

    return (
        <Form
            {...updateNotificationSettings.form()}
            options={{ preserveScroll: true }}
            disableWhileProcessing
            setDefaultsOnSuccess
        >
            {({ processing, errors, isDirty, recentlySuccessful, reset }) => (
                <SettingsCard
                    as="div"
                    title="Email notifications"
                    description="Off by default. Choose what you want emailed when you aren't looking at kviqi."
                >
                    <input
                        type="hidden"
                        name="email_assigned"
                        value={assigned ? '1' : '0'}
                    />
                    <input
                        type="hidden"
                        name="email_mentioned"
                        value={mentioned ? '1' : '0'}
                    />
                    <input
                        type="hidden"
                        name="email_replied"
                        value={replied ? '1' : '0'}
                    />
                    <input
                        type="hidden"
                        name="email_agent_waiting"
                        value={agentWaiting ? '1' : '0'}
                    />
                    <input type="hidden" name="email_mode" value={mode} />
                    <input
                        type="hidden"
                        name="digest_hour"
                        value={digestHour}
                    />
                    <input
                        type="hidden"
                        name="digest_timezone"
                        value={digestTimezone}
                    />

                    {!settings.email_available ? (
                        <SettingsRow label="Status">
                            <p className="pt-0 text-sm text-muted-foreground sm:pt-2">
                                No outgoing mail server is configured on this
                                server yet. Your choices are saved and will
                                start sending once mail is set up.
                            </p>
                        </SettingsRow>
                    ) : null}

                    <SettingsRow
                        label="Assigned to a task"
                        hint="When someone assigns a task to you"
                        htmlFor="notify-assigned"
                    >
                        <div className="flex min-h-11 items-center gap-3 sm:min-h-[38px]">
                            <Checkbox
                                id="notify-assigned"
                                checked={assigned}
                                onCheckedChange={(checked) =>
                                    setAssigned(checked === true)
                                }
                            />
                            <span className="text-sm">
                                {assigned ? 'On' : 'Off'}
                            </span>
                        </div>
                        <InputError message={errors.email_assigned} />
                    </SettingsRow>

                    <SettingsRow
                        label="Mentioned"
                        hint="When someone tags you in a task comment or chat"
                        htmlFor="notify-mentioned"
                    >
                        <div className="flex min-h-11 items-center gap-3 sm:min-h-[38px]">
                            <Checkbox
                                id="notify-mentioned"
                                checked={mentioned}
                                onCheckedChange={(checked) =>
                                    setMentioned(checked === true)
                                }
                            />
                            <span className="text-sm">
                                {mentioned ? 'On' : 'Off'}
                            </span>
                        </div>
                        <InputError message={errors.email_mentioned} />
                    </SettingsRow>

                    <SettingsRow
                        label="Replies"
                        hint="When someone replies to a comment thread you're in"
                        htmlFor="notify-replied"
                    >
                        <div className="flex min-h-11 items-center gap-3 sm:min-h-[38px]">
                            <Checkbox
                                id="notify-replied"
                                checked={replied}
                                onCheckedChange={(checked) =>
                                    setReplied(checked === true)
                                }
                            />
                            <span className="text-sm">
                                {replied ? 'On' : 'Off'}
                            </span>
                        </div>
                        <InputError message={errors.email_replied} />
                    </SettingsRow>

                    <SettingsRow
                        label="Agent waiting on you"
                        hint="When an agent asks a question, shares a plan, or waits for your approval"
                        htmlFor="notify-agent-waiting"
                    >
                        <div className="flex min-h-11 items-center gap-3 sm:min-h-[38px]">
                            <Checkbox
                                id="notify-agent-waiting"
                                checked={agentWaiting}
                                onCheckedChange={(checked) =>
                                    setAgentWaiting(checked === true)
                                }
                            />
                            <span className="text-sm">
                                {agentWaiting ? 'On' : 'Off'}
                            </span>
                        </div>
                        <InputError message={errors.email_agent_waiting} />
                    </SettingsRow>

                    <SettingsRow
                        label="Delivery"
                        hint={
                            mode === 'daily_digest'
                                ? 'One summary email per day with anything you still have not read'
                                : 'Waits 5 minutes so anything you see in kviqi is skipped, and batches several into one email'
                        }
                        htmlFor="notify-mode"
                    >
                        <Select
                            value={mode}
                            onValueChange={(value) =>
                                setMode(value as TEmailNotificationMode)
                            }
                            disabled={!anyEnabled}
                        >
                            <SelectTrigger
                                id="notify-mode"
                                className="h-11 w-full rounded-lg sm:h-[38px]"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="batched">
                                    After a few minutes (batched)
                                </SelectItem>
                                <SelectItem value="daily_digest">
                                    Daily digest instead
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            className="mt-1.5"
                            message={errors.email_mode}
                        />
                    </SettingsRow>

                    {mode === 'daily_digest' && anyEnabled ? (
                        <>
                            <SettingsRow
                                label="Digest time"
                                hint="Hour of day to send your summary"
                                htmlFor="notify-digest-hour"
                            >
                                <Select
                                    value={digestHour}
                                    onValueChange={setDigestHour}
                                >
                                    <SelectTrigger
                                        id="notify-digest-hour"
                                        className="h-11 w-full rounded-lg sm:h-[38px]"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {HOURS.map((option) => (
                                            <SelectItem
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError
                                    className="mt-1.5"
                                    message={errors.digest_hour}
                                />
                            </SettingsRow>

                            <SettingsRow
                                label="Timezone"
                                hint="IANA timezone, such as Europe/Copenhagen or UTC"
                                htmlFor="notify-digest-timezone"
                            >
                                <div className="flex gap-2">
                                    <Input
                                        id="notify-digest-timezone"
                                        type="text"
                                        value={digestTimezone}
                                        onChange={(event) =>
                                            setDigestTimezone(
                                                event.target.value,
                                            )
                                        }
                                        placeholder="UTC"
                                        aria-invalid={
                                            errors.digest_timezone
                                                ? true
                                                : undefined
                                        }
                                    />
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={detectTimezone}
                                    >
                                        Use local
                                    </Button>
                                </div>
                                <InputError
                                    className="mt-1.5"
                                    message={errors.digest_timezone}
                                />
                            </SettingsRow>
                        </>
                    ) : null}

                    <SettingsSaveFooter
                        isDirty={isDirty || hasChangedChoices}
                        processing={processing}
                        recentlySuccessful={recentlySuccessful}
                        onDiscard={() => {
                            reset();
                            discardChoices();
                        }}
                    />
                </SettingsCard>
            )}
        </Form>
    );
}
