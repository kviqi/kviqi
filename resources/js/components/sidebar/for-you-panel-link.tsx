import { usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { SidebarPanelLink } from '@/components/sidebar/sidebar-panel-link';
import { forYouUrl } from '@/lib/for-you';
import type { TForYouView } from '@/lib/for-you';
import { cn } from '@/lib/utils';

export interface IForYouPanelLinkProps {
    view: TForYouView;
    project?: string | null;
    icon?: LucideIcon;
    leading?: ReactNode;
    count?: number;
    /** After the count, such as "new". */
    countLabel?: string;
    /** A warm badge for the count, for what waits on the person. */
    isUrgent?: boolean;
    children: ReactNode;
}

/** One For you list in the panel, with how much it holds. */
export function ForYouPanelLink({
    view,
    project = null,
    icon,
    leading,
    count,
    countLabel,
    isUrgent = false,
    children,
}: IForYouPanelLinkProps) {
    const { props } = usePage<{
        view?: TForYouView;
        project?: string | null;
    }>();
    const isActive = props.view === view && (props.project ?? null) === project;
    const hasCount = count !== undefined && count > 0;

    return (
        <li>
            <SidebarPanelLink
                href={forYouUrl(view, project)}
                preserveScroll
                isActive={isActive}
                icon={icon}
                leading={leading}
                trailing={
                    hasCount ? (
                        <span
                            className={cn(
                                'text-xs',
                                isUrgent
                                    ? 'rounded-full bg-warning px-1.5 font-bold text-sidebar'
                                    : isActive
                                      ? 'opacity-85'
                                      : 'text-sidebar-muted',
                            )}
                        >
                            {countLabel ? `${count} ${countLabel}` : count}
                        </span>
                    ) : null
                }
            >
                {children}
            </SidebarPanelLink>
        </li>
    );
}
