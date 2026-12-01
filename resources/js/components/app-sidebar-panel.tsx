import { APP_SECTIONS } from '@/components/app-sections';
import { SidebarBookmarks } from '@/components/sidebar/sidebar-bookmarks';
import { useCurrentSection } from '@/hooks/use-current-section';

/**
 * The navy panel beside the rail. It lists the current section's places,
 * always in the same spot and width, below the bookmarks. It hides when the
 * sidebar is collapsed to the rail.
 */
export function AppSidebarPanel() {
    const SectionPanel = APP_SECTIONS[useCurrentSection()].panel;

    return (
        <div className="flex min-w-0 flex-1 flex-col bg-sidebar text-sidebar-foreground group-data-[collapsible=icon]:hidden">
            <SidebarBookmarks />
            <SectionPanel />
        </div>
    );
}
