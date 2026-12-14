import { Head } from '@inertiajs/react';
import {
    index as exportsIndex,
    storeStack,
} from '@/actions/App/Http/Controllers/Web/ExportController';
import { ExportPanel } from '@/components/settings/export-panel';
import { SettingsPageHeader } from '@/components/settings/settings-page-header';
import { edit as editAiSettings } from '@/routes/ai-settings';

export interface IExportPageProps {
    exports: App.Actions.Export.Data.ExportData[];
}

export default function ExportSettings({ exports }: IExportPageProps) {
    return (
        <>
            <Head title="Export" />

            <SettingsPageHeader
                title="Export"
                description="Take everything in this stack out of kviqi as one zip"
            />

            <ExportPanel
                title="Export the stack"
                description="Projects, sprints, lists, tasks, subtasks, comments, group chats and channels, notes, agents, routines, members, teams, statuses and tags as JSON, plus project files as they were uploaded. It has everything in the stack, private projects and channels included, even ones you can't open. Direct messages and personal todos stay out: each person exports their own from their profile. Secrets such as AI keys and tokens are never included. Only you can download it, for 7 days."
                exports={exports}
                start={storeStack.form()}
            />
        </>
    );
}

ExportSettings.layout = {
    breadcrumbs: [
        {
            title: 'Stack settings',
            href: editAiSettings(),
        },
        {
            title: 'Export',
            href: exportsIndex(),
        },
    ],
};
