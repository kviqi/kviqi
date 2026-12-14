import { usePage } from '@inertiajs/react';
import { CircleDashed } from 'lucide-react';
import { useState } from 'react';
import { SidebarContainerNav } from '@/components/containers/sidebar-container-nav';
import { SidebarCreateMenu } from '@/components/containers/sidebar-create-menu';
import { SidebarPanelHeader } from '@/components/sidebar/sidebar-panel-header';
import { SidebarPanelLink } from '@/components/sidebar/sidebar-panel-link';
import { SidebarPanelSearch } from '@/components/sidebar/sidebar-panel-search';
import { WorkspaceSwitcher } from '@/components/workspace-switcher';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useSidebarData } from '@/hooks/use-sidebar-data';
import { isGuest } from '@/lib/can-manage-stack';
import { filterSidebarContainers } from '@/lib/sidebar-container-groups';
import { index as statusSetsIndex } from '@/routes/status-sets';

/**
 * Home and Projects: the workspace, a "+" for new projects, a filter, the
 * projects and sprints, and the status sets link.
 */
export function ProjectsPanel() {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const { containers, statusSets } = useSidebarData();
    const [query, setQuery] = useState('');
    const guest = isGuest(usePage().props.auth.user);

    return (
        <>
            <SidebarPanelHeader
                title={<WorkspaceSwitcher />}
                action={
                    guest ? undefined : (
                        <SidebarCreateMenu statusSets={statusSets} />
                    )
                }
            />
            <SidebarPanelSearch
                value={query}
                onChange={setQuery}
                label="Find a project"
            />
            <nav
                aria-label="Projects"
                className="min-h-0 flex-1 space-y-4 overflow-y-auto px-2.5 pt-1 pb-4"
            >
                <SidebarContainerNav
                    containers={filterSidebarContainers(containers, query)}
                    query={query}
                />
            </nav>
            {guest ? null : (
                <div className="border-t border-sidebar-border p-2.5">
                    <SidebarPanelLink
                        href={statusSetsIndex()}
                        prefetch
                        icon={CircleDashed}
                        isActive={isCurrentOrParentUrl(statusSetsIndex())}
                    >
                        Status sets
                    </SidebarPanelLink>
                </div>
            )}
        </>
    );
}
