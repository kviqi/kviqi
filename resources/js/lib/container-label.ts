type TSidebarContainerData = App.Actions.Container.Data.SidebarContainerData;

/** What kind of container it is, such as "Project" or "Current sprint". */
export function containerKindLabel(
    item: Pick<TSidebarContainerData, 'type'> &
        Partial<Pick<TSidebarContainerData, 'sprint_series_role'>>,
): string {
    if (item.sprint_series_role === 'backlog') {
        return 'Series backlog';
    }

    if (item.sprint_series_role === 'current') {
        return 'Current sprint';
    }

    if (item.sprint_series_role === 'upcoming') {
        return 'Upcoming sprint';
    }

    switch (item.type) {
        case 'sprint':
            return 'Sprint';
        case 'project':
            return 'Project';
        case 'list':
            return 'List';
        default:
            return item.type;
    }
}
