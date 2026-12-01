import type { TSidebarContainerData } from '@/components/containers/types';

export interface ISprintSeriesSidebarGroup {
    key: string;
    name: string;
    backlog: TSidebarContainerData | null;
    sprints: TSidebarContainerData[];
}

export interface ISidebarContainerGroups {
    sprintSeries: ISprintSeriesSidebarGroup[];
    projects: TSidebarContainerData[];
}

function isSprintSeriesMember(container: TSidebarContainerData): boolean {
    return (
        container.sprint_series !== null &&
        (container.sprint_series_role === 'backlog' ||
            container.type === 'sprint')
    );
}

/**
 * Splits the sidebar containers into sprint series (each with its backlog
 * and sprints, sorted by name) and the remaining projects.
 */
export function groupSidebarContainers(
    containers: TSidebarContainerData[],
): ISidebarContainerGroups {
    const groups = new Map<string, ISprintSeriesSidebarGroup>();
    const projects: TSidebarContainerData[] = [];

    for (const container of containers) {
        if (
            !isSprintSeriesMember(container) ||
            container.sprint_series === null
        ) {
            projects.push(container);

            continue;
        }

        const seriesKey = container.sprint_series.public_id;
        const group = groups.get(seriesKey) ?? {
            key: seriesKey,
            name: container.sprint_series.name,
            backlog: null,
            sprints: [],
        };

        if (container.sprint_series_role === 'backlog') {
            group.backlog = container;
        } else {
            group.sprints.push(container);
        }

        groups.set(seriesKey, group);
    }

    const sprintSeries = Array.from(groups.values()).sort((left, right) =>
        left.name.localeCompare(right.name),
    );

    return { sprintSeries, projects };
}

/**
 * Keeps the containers whose name, or sprint series name, contains the
 * query (ignoring case). An empty query keeps everything.
 */
export function filterSidebarContainers(
    containers: TSidebarContainerData[],
    query: string,
): TSidebarContainerData[] {
    const needle = query.trim().toLocaleLowerCase();

    if (needle === '') {
        return containers;
    }

    return containers.filter(
        (container) =>
            container.name.toLocaleLowerCase().includes(needle) ||
            (container.sprint_series?.name.toLocaleLowerCase() ?? '').includes(
                needle,
            ),
    );
}

/** The first container in the order the sidebar lists them. */
export function firstSidebarContainer(
    containers: TSidebarContainerData[],
): TSidebarContainerData | null {
    const { sprintSeries, projects } = groupSidebarContainers(containers);

    for (const group of sprintSeries) {
        const first = group.backlog ?? group.sprints[0];

        if (first) {
            return first;
        }
    }

    return projects[0] ?? null;
}
