export type TStandupDashboard = App.Actions.Standup.Data.StandupDashboardData;
export type TStandupNote = App.Actions.Standup.Data.StandupNoteData;
export type TStandupPointer = App.Actions.Standup.Data.StandupPointerData;
export type TAiSettingsPage = App.Actions.AiSettings.Data.AiSettingsPageData;
export type TAiSettings = App.Actions.AiSettings.Data.AiSettingsData;
export type TAiProviderOption =
    App.Actions.AiSettings.Data.AiProviderOptionData;
export type TAiProvider = App.Enums.AiProvider;

/** "Mon 16 Nov · 08:30", the heading of one standup. */
export function formatStandupHeading(value: string): string {
    const date = new Date(value);
    const day = date.toLocaleDateString(undefined, {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
    });
    const time = date.toLocaleTimeString(undefined, {
        hour: '2-digit',
        minute: '2-digit',
    });

    return `${day} · ${time}`;
}

/** "Last run today at 08:30", or the date when it was another day. */
export function formatLastRun(value: string, now: Date): string {
    const date = new Date(value);
    const time = date.toLocaleTimeString(undefined, {
        hour: '2-digit',
        minute: '2-digit',
    });

    if (date.toDateString() === now.toDateString()) {
        return `Last run today at ${time}`;
    }

    return `Last run ${date.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' })} at ${time}`;
}
