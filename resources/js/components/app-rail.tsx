import { usePage } from '@inertiajs/react';
import { useMemo } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { AppRailLink } from '@/components/app-rail-link';
import { APP_SECTIONS } from '@/components/app-sections';
import type { TAppSection } from '@/components/app-sections';
import { BetaRailBadge } from '@/components/beta-rail-badge';
import { NavUser } from '@/components/nav-user';
import { UnreadRailLink } from '@/components/unread-rail-link';
import { useCurrentSection } from '@/hooks/use-current-section';
import { useSidebarData } from '@/hooks/use-sidebar-data';
import { isGuest } from '@/lib/can-manage-stack';
import { firstSidebarContainer } from '@/lib/sidebar-container-groups';

/** The sections a guest can't use. */
const GUEST_HIDDEN_SECTIONS: TAppSection[] = ['agents', 'routines'];

/** The sections with a rail button, in order. */
const RAIL_SECTIONS = (Object.keys(APP_SECTIONS) as TAppSection[]).flatMap(
    (key) => {
        const { label, rail } = APP_SECTIONS[key];

        return rail ? [[key, { label, rail }] as const] : [];
    },
);

/**
 * The narrow dark rail with the app's main sections; the panel beside it
 * lists the current one's places. It stays visible when the panel is
 * collapsed. Settings has no icon here: the account menu leads there.
 */
export function AppRail() {
    const currentSection = useCurrentSection();
    const { inbox_unread_count, activity_unread_count, auth } = usePage().props;
    const guest = isGuest(auth.user);
    const sections = guest
        ? RAIL_SECTIONS.filter(([key]) => !GUEST_HIDDEN_SECTIONS.includes(key))
        : RAIL_SECTIONS;
    const unreadCounts: Partial<Record<TAppSection, number>> = {
        messages: inbox_unread_count,
        for_you: activity_unread_count,
    };
    const { containers } = useSidebarData();
    const firstContainer = useMemo(
        () => firstSidebarContainer(containers),
        [containers],
    );

    return (
        <nav
            aria-label="Main"
            className="flex h-full w-(--sidebar-width-icon) shrink-0 flex-col items-center gap-1.5 overflow-y-auto bg-rail py-3.5 text-rail-foreground"
        >
            <AppLogoIcon className="mb-3.5 size-9.5 shrink-0 rounded-[10px]" />
            <BetaRailBadge />
            {sections.map(([key, { label, rail }]) => {
                const linkProps = {
                    href: rail.href(firstContainer),
                    label,
                    icon: rail.icon,
                    isActive: currentSection === key,
                };
                const unreadCount = unreadCounts[key];

                return unreadCount === undefined ? (
                    <AppRailLink key={key} {...linkProps} />
                ) : (
                    <UnreadRailLink
                        key={key}
                        {...linkProps}
                        unreadCount={unreadCount}
                    />
                );
            })}
            <div className="flex-1" />
            <NavUser />
        </nav>
    );
}
