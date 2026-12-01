import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import { AppRail } from '@/components/app-rail';
import { AppSidebarPanel } from '@/components/app-sidebar-panel';
import { Sidebar, useSidebar } from '@/components/ui/sidebar';

/**
 * The app's navigation: the dark rail and, beside it, the navy panel with
 * the current section's places. Collapsing the sidebar leaves the rail. On
 * phones it is a sheet that closes once you go somewhere.
 */
export function AppSidebar() {
    const { setOpenMobile } = useSidebar();

    useEffect(
        () => router.on('navigate', () => setOpenMobile(false)),
        [setOpenMobile],
    );

    return (
        <Sidebar
            collapsible="icon"
            variant="sidebar"
            className="group-data-[side=left]:border-r-0"
        >
            <div className="flex h-full min-h-0">
                <AppRail />
                <AppSidebarPanel />
            </div>
        </Sidebar>
    );
}
