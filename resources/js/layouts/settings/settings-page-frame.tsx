import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

export interface ISettingsPageFrameProps {
    title: string;
    description: string;
    /** The pages to switch between when the section panel is not on screen. */
    navItems: NavItem[];
    children: ReactNode;
}

/**
 * A settings page: its cards in one column. The settings menu lives in the
 * section panel; on phones, and when the panel is collapsed, the page shows
 * the "Settings" heading and the menu above the content instead.
 */
export function SettingsPageFrame({
    title,
    description,
    navItems,
    children,
}: ISettingsPageFrameProps) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const hasNav = navItems.length > 0;

    return (
        <div className="min-h-full bg-background px-4 py-6 md:px-10 md:pt-[26px]">
            <div className="panel-shown:hidden">
                <Heading title={title} description={description} />
            </div>

            <div className="flex flex-col lg:flex-row lg:space-x-12">
                {hasNav ? (
                    <>
                        <aside className="w-full max-w-xl lg:w-48 panel-shown:hidden">
                            <nav
                                className="flex flex-col space-y-1 space-x-0"
                                aria-label={title}
                            >
                                {navItems.map((item) => {
                                    const isActive = isCurrentOrParentUrl(
                                        item.href,
                                    );

                                    return (
                                        <Button
                                            key={toUrl(item.href)}
                                            size="sm"
                                            variant="ghost"
                                            asChild
                                            className={cn(
                                                'min-h-11 w-full justify-start md:min-h-8',
                                                isActive && 'bg-muted',
                                            )}
                                        >
                                            <Link
                                                href={item.href}
                                                aria-current={
                                                    isActive
                                                        ? 'page'
                                                        : undefined
                                                }
                                            >
                                                {item.icon ? (
                                                    <item.icon className="size-4" />
                                                ) : null}
                                                {item.title}
                                            </Link>
                                        </Button>
                                    );
                                })}
                            </nav>
                        </aside>

                        <Separator className="my-6 lg:hidden panel-shown:hidden" />
                    </>
                ) : null}

                <div className="min-w-0 flex-1 space-y-[18px] pb-10 md:max-w-[720px]">
                    {children}
                </div>
            </div>
        </div>
    );
}
