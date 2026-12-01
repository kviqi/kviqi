import { Breadcrumbs } from '@/components/breadcrumbs';
import { TopBarSearch } from '@/components/search/top-bar-search';
import { NextTodoControl } from '@/components/todos/next-todo-control';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    return (
        <header className="sticky top-0 z-10 flex h-13 shrink-0 items-center gap-2 border-b border-border bg-background px-4">
            <div className="flex min-w-0 flex-1 items-center gap-2.5">
                <SidebarTrigger
                    variant="outline"
                    className="size-11 shrink-0 rounded-lg text-muted-foreground shadow-none hover:text-foreground md:size-8"
                />
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>
            <div className="mx-1 w-full max-w-[min(100%,20rem)] min-w-0 sm:mx-2 sm:max-w-sm md:max-w-md">
                <TopBarSearch />
            </div>
            <div className="flex min-w-0 flex-1 justify-end">
                <NextTodoControl />
            </div>
        </header>
    );
}
