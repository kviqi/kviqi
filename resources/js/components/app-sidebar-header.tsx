import { router } from '@inertiajs/react';
import { Search, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { TopBarSearch } from '@/components/search/top-bar-search';
import { NextTodoControl } from '@/components/todos/next-todo-control';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useIsMobile } from '@/hooks/use-mobile';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

/**
 * The bar over every page: the sidebar's toggle, where you are, search and
 * your next todo. On phones search sits behind an icon and, opened, takes
 * the whole bar until you close it or go somewhere.
 */
export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const isMobile = useIsMobile();
    const [isMobileSearchOpen, setIsMobileSearchOpen] = useState(false);
    /** Phone search, open, takes the whole bar. */
    const isSearchFillingBar = isMobile && isMobileSearchOpen;
    const closeMobileSearch = (): void => setIsMobileSearchOpen(false);

    useEffect(() => router.on('navigate', closeMobileSearch), []);

    return (
        <header className="sticky top-0 z-10 flex h-13 shrink-0 items-center gap-2 border-b border-border bg-background px-3 md:px-4">
            {isSearchFillingBar ? null : (
                <div className="flex min-w-0 flex-1 items-center gap-2.5">
                    <SidebarTrigger
                        variant="outline"
                        className="size-11 shrink-0 rounded-lg text-muted-foreground shadow-none hover:text-foreground md:size-8"
                    />
                    <Breadcrumbs breadcrumbs={breadcrumbs} />
                </div>
            )}
            {!isMobile || isSearchFillingBar ? (
                <div className="min-w-0 max-md:flex-1 md:mx-2 md:w-full md:max-w-md">
                    <TopBarSearch
                        autoFocus={isSearchFillingBar}
                        onDismiss={closeMobileSearch}
                    />
                </div>
            ) : null}
            {isMobile ? (
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    onClick={() => setIsMobileSearchOpen((open) => !open)}
                    aria-label={
                        isSearchFillingBar ? 'Close search' : 'Open search'
                    }
                    className="size-11 shrink-0 text-muted-foreground"
                >
                    {isSearchFillingBar ? <X /> : <Search />}
                </Button>
            ) : null}
            {isSearchFillingBar ? null : (
                <div className="flex min-w-0 shrink-0 justify-end md:flex-1">
                    <NextTodoControl />
                </div>
            )}
        </header>
    );
}
