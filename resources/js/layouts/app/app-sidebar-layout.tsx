import { usePage } from '@inertiajs/react';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { SidebarInset, SidebarProvider } from '@/components/ui/sidebar';
import { useWorkspaceRealtime } from '@/hooks/use-workspace-realtime';
import { cn } from '@/lib/utils';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
    fullHeight = false,
}: AppLayoutProps) {
    const isSidebarOpen = usePage().props.sidebarOpen;

    useWorkspaceRealtime();

    return (
        <SidebarProvider defaultOpen={isSidebarOpen}>
            <AppSidebar />
            {/*
             * The shell is exactly one screen tall and the area below the
             * header is the page's only vertical scroller. Before, the
             * page scrolled the window while `<main>` was a scroll box of
             * its own (its `overflow-x-hidden` made it one), so the wheel
             * could get caught by the wrong one and scrolling felt sticky.
             */}
            <SidebarInset className="h-svh overflow-hidden">
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                <div
                    // Inertia saves and restores the scroll of this region
                    // on navigation, as it does for the window.
                    scroll-region=""
                    data-slot="app-scroll-region"
                    className={cn(
                        'flex min-h-0 flex-1 flex-col overflow-x-hidden',
                        fullHeight
                            ? 'overflow-y-hidden'
                            : 'overflow-y-auto overscroll-y-contain *:shrink-0',
                    )}
                >
                    {children}
                </div>
            </SidebarInset>
        </SidebarProvider>
    );
}
