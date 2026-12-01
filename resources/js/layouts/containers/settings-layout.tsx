import { Link, setLayoutProps, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import type { TContainerData } from '@/components/containers/types';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import { settings, show as showContainer } from '@/routes/containers';
import {
    agents,
    deleteMethod,
    repository,
    skills,
    statusSet,
} from '@/routes/containers/settings';
import { settings as sprintSeriesSettings } from '@/routes/sprint-series';
import type { NavItem } from '@/types';

export interface IContainerSettingsLayoutProps {
    children: ReactNode;
}

export default function ContainerSettingsLayout({
    children,
}: IContainerSettingsLayoutProps) {
    const { container } = usePage<{ container: TContainerData }>().props;
    const { isCurrentUrl } = useCurrentUrl();
    const items: NavItem[] = [
        {
            title: 'Status set',
            href: statusSet(container.public_id),
            icon: null,
        },
        {
            title: 'Settings',
            href: settings(container.public_id),
            icon: null,
        },
        {
            title: 'Repository',
            href: repository(container.public_id),
            icon: null,
        },
        {
            title: 'Agents',
            href: agents(container.public_id),
            icon: null,
        },
        {
            title: 'Skills',
            href: skills(container.public_id),
            icon: null,
        },
        ...(container.sprint_series
            ? [
                  {
                      title: 'Series settings',
                      href: sprintSeriesSettings(
                          container.sprint_series.public_id,
                      ),
                      icon: null,
                  },
              ]
            : []),
        {
            title: 'Delete',
            href: deleteMethod(container.public_id),
            icon: null,
        },
    ];

    setLayoutProps({
        breadcrumbs: [
            {
                title: container.name,
                href: showContainer(container.public_id),
            },
            { title: 'Settings', href: settings(container.public_id) },
        ],
    });

    return (
        <div className="px-4 py-6">
            <Heading
                title={container.name}
                description="Settings for this container"
            />

            <div className="flex flex-col lg:flex-row lg:space-x-12">
                <aside className="w-full max-w-xl lg:w-48">
                    <nav
                        className="flex flex-col space-y-1 space-x-0"
                        aria-label="Container settings"
                    >
                        {items.map((item) => (
                            <Button
                                key={toUrl(item.href)}
                                size="sm"
                                variant="ghost"
                                asChild
                                className={cn('w-full justify-start', {
                                    'bg-muted': isCurrentUrl(item.href),
                                    'text-destructive hover:text-destructive':
                                        item.title === 'Delete',
                                })}
                            >
                                <Link href={item.href}>{item.title}</Link>
                            </Button>
                        ))}
                    </nav>
                </aside>

                <Separator className="my-6 lg:hidden" />

                <div className="flex-1 md:max-w-2xl">
                    <section className="max-w-xl space-y-12">
                        {children}
                    </section>
                </div>
            </div>
        </div>
    );
}
