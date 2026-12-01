import { SidebarContainerNavItem } from '@/components/containers/sidebar-container-nav-item';
import type { TSidebarContainerData } from '@/components/containers/types';
import { BookmarkMenuItem } from '@/components/sidebar/bookmark-menu-item';
import { SidebarPanelGroup } from '@/components/sidebar/sidebar-panel-group';
import { groupSidebarContainers } from '@/lib/sidebar-container-groups';

interface ISidebarContainerNavProps {
    /** The containers to list, already filtered. */
    containers: TSidebarContainerData[];
    /** What the list is filtered by, for the empty state. */
    query: string;
}

/**
 * The panel's places: each sprint series with its backlog and sprints, then
 * the remaining projects. A series' title has a menu, also on right-click, to
 * bookmark whichever sprint is its latest.
 */
export function SidebarContainerNav({
    containers,
    query,
}: ISidebarContainerNavProps) {
    const { sprintSeries, projects } = groupSidebarContainers(containers);

    if (containers.length === 0) {
        return (
            <p className="px-2 py-3 text-sm text-sidebar-muted">
                {query.trim() === ''
                    ? 'No projects yet. Make one with the + button.'
                    : `No projects match “${query.trim()}”.`}
            </p>
        );
    }

    return (
        <>
            {sprintSeries.map((group) => (
                <SidebarPanelGroup
                    key={group.key}
                    title={group.name}
                    menuItems={
                        <BookmarkMenuItem
                            kind="sprint_series"
                            targetPublicId={group.key}
                            label="Bookmark the latest sprint"
                        />
                    }
                >
                    {group.backlog && (
                        <SidebarContainerNavItem container={group.backlog} />
                    )}
                    {group.sprints.map((container) => (
                        <SidebarContainerNavItem
                            key={container.public_id}
                            container={container}
                        />
                    ))}
                </SidebarPanelGroup>
            ))}

            {projects.length > 0 ? (
                <SidebarPanelGroup title="Projects">
                    {projects.map((container) => (
                        <SidebarContainerNavItem
                            key={container.public_id}
                            container={container}
                        />
                    ))}
                </SidebarPanelGroup>
            ) : null}
        </>
    );
}
