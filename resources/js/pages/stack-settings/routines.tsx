import { Head, Link } from '@inertiajs/react';
import { RoutinesEnabledSwitch } from '@/components/settings/routines-enabled-switch';
import { SettingsCard, SettingsRow } from '@/components/settings/settings-card';
import { SettingsPageHeader } from '@/components/settings/settings-page-header';
import { edit as editMailSettings } from '@/routes/mail-settings';
import { edit as editRoutineSettings } from '@/routes/routine-settings';
import { index as routinesIndex } from '@/routes/routines';

export interface IRoutineSettingsPageProps {
    settings: App.Actions.Routine.Data.RoutineSettingsData;
}

/** Stack settings for routines: whether they run at all in this workspace. */
export default function RoutineSettings({
    settings,
}: IRoutineSettingsPageProps) {
    return (
        <>
            <Head title="Routines" />

            <SettingsPageHeader
                title="Routines"
                description="Jobs agents do by themselves on a schedule, for everyone in this workspace"
            />

            <SettingsCard
                title="Routines in this workspace"
                description={
                    <>
                        People set them up on the{' '}
                        <Link
                            href={routinesIndex()}
                            className="font-medium text-foreground underline underline-offset-4"
                        >
                            Routines
                        </Link>{' '}
                        page. Saved as you flip it.
                    </>
                }
            >
                <SettingsRow
                    label="Run routines"
                    labelId="routines-enabled-label"
                    hint={
                        settings.can_change
                            ? 'Off stops every routine from starting. Each keeps its settings for when they are back on.'
                            : 'Only a stack admin can change this.'
                    }
                >
                    <RoutinesEnabledSwitch
                        enabled={settings.enabled}
                        canChange={settings.can_change}
                        labelledBy="routines-enabled-label"
                    />
                </SettingsRow>
                <SettingsRow label="Limits">
                    <p className="pt-0 text-sm text-muted-foreground sm:pt-2">
                        Up to {settings.max_active_per_person} active routines
                        per person and {settings.max_active_per_stack} in the
                        workspace, each running at most every hour.
                    </p>
                </SettingsRow>
                <SettingsRow label="Email">
                    <p className="pt-0 text-sm text-muted-foreground sm:pt-2">
                        {settings.email_available
                            ? 'Routines can send email, with replies going to the routine’s owner. '
                            : 'No mail server is set up, so routines can’t send email. '}
                        <Link
                            href={editMailSettings()}
                            className="font-medium text-foreground underline underline-offset-4"
                        >
                            Configure workspace mail
                        </Link>
                        .
                    </p>
                </SettingsRow>
            </SettingsCard>
        </>
    );
}

RoutineSettings.layout = {
    breadcrumbs: [
        {
            title: 'Stack settings',
            href: editRoutineSettings(),
        },
        {
            title: 'Routines',
            href: editRoutineSettings(),
        },
    ],
};
