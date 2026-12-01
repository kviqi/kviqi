import { Head } from '@inertiajs/react';
import { SettingsCard, SettingsRow } from '@/components/settings/settings-card';
import { SettingsPageHeader } from '@/components/settings/settings-page-header';
import { TaskViewPreferenceTabs } from '@/components/settings/task-view-preference-tabs';
import { edit as editInterface } from '@/routes/interface';

export default function InterfaceSettings() {
    return (
        <>
            <Head title="Interface settings" />

            <SettingsPageHeader
                title="Interface"
                description="How tasks and boards behave for you"
            />

            <SettingsCard
                title="Task details"
                description="Saved in this browser as you pick."
            >
                <SettingsRow
                    label="Open tasks in"
                    labelId="task-view-label"
                    hint="When you click a task on a board or list"
                >
                    <TaskViewPreferenceTabs labelledBy="task-view-label" />
                    <p className="mt-2.5 text-[13px] text-muted-foreground">
                        A side sheet slides in from the right. A modal opens in
                        the middle, over the board.
                    </p>
                </SettingsRow>
            </SettingsCard>
        </>
    );
}

InterfaceSettings.layout = {
    breadcrumbs: [
        {
            title: 'Interface settings',
            href: editInterface(),
        },
    ],
};
