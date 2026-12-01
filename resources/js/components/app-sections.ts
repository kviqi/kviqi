import type { InertiaLinkProps } from '@inertiajs/react';
import {
    Bot,
    CalendarClock,
    House,
    Inbox,
    ListChecks,
    MessageCircle,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ComponentType } from 'react';
import type { TSidebarContainerData } from '@/components/containers/types';
import { AgentsPanel } from '@/components/sidebar/agents-panel';
import { ForYouPanel } from '@/components/sidebar/for-you-panel';
import { MessagesPanel } from '@/components/sidebar/messages-panel';
import { ProjectsPanel } from '@/components/sidebar/projects-panel';
import { RoutinesPanel } from '@/components/sidebar/routines-panel';
import { SettingsPanel } from '@/components/sidebar/settings-panel';
import type { UseCurrentUrlReturn } from '@/hooks/use-current-url';
import { dashboard } from '@/routes';
import { index as agentsIndex } from '@/routes/agents';
import { show as showContainer } from '@/routes/containers';
import { index as forYouIndex } from '@/routes/for-you';
import { index as inboxIndex } from '@/routes/inbox';
import { index as routinesIndex } from '@/routes/routines';
import { index as stackSettingsIndex } from '@/routes/stack-settings';
import { index as statusSetsIndex } from '@/routes/status-sets';
import { index as todosIndex } from '@/routes/todos';

/**
 * The app's main sections. The rail picks one and the navy panel lists its
 * places. Settings has no rail icon; the account menu leads there.
 */
export type TAppSection =
    | 'home'
    | 'for_you'
    | 'projects'
    | 'messages'
    | 'agents'
    | 'routines'
    | 'settings';

type THref = NonNullable<InertiaLinkProps['href']>;

export interface IAppSection {
    label: string;
    /** Its rail button, or null for a section the rail leaves out. */
    rail: {
        icon: LucideIcon;
        /** Projects opens the first project the panel lists. */
        href(firstContainer: TSidebarContainerData | null): THref;
    } | null;
    /**
     * Whether the current page belongs to it. Projects has none: it takes
     * every page no other section does (projects, tasks, status sets, search).
     */
    isCurrent: ((url: UseCurrentUrlReturn) => boolean) | null;
    /** What the navy panel lists for it. */
    panel: ComponentType;
}

/** Personal settings pages; the bare `/settings` route only redirects. */
const PERSONAL_SETTINGS_PATH_PREFIX = '/settings/';

/** Every section, in the rail's order. */
export const APP_SECTIONS: Record<TAppSection, IAppSection> = {
    home: {
        label: 'Home',
        rail: { icon: House, href: () => dashboard() },
        isCurrent: ({ isCurrentUrl }) => isCurrentUrl(dashboard()),
        panel: ProjectsPanel,
    },
    for_you: {
        label: 'For you',
        rail: { icon: Inbox, href: () => forYouIndex() },
        isCurrent: ({ isCurrentOrParentUrl }) =>
            isCurrentOrParentUrl(forYouIndex()) ||
            isCurrentOrParentUrl(todosIndex()),
        panel: ForYouPanel,
    },
    projects: {
        label: 'Projects',
        rail: {
            icon: ListChecks,
            href: (firstContainer) =>
                firstContainer
                    ? showContainer(firstContainer.public_id)
                    : statusSetsIndex(),
        },
        isCurrent: null,
        panel: ProjectsPanel,
    },
    messages: {
        label: 'Chat',
        rail: { icon: MessageCircle, href: () => inboxIndex() },
        isCurrent: ({ isCurrentOrParentUrl }) =>
            isCurrentOrParentUrl(inboxIndex()),
        panel: MessagesPanel,
    },
    agents: {
        label: 'Agents',
        rail: { icon: Bot, href: () => agentsIndex() },
        isCurrent: ({ isCurrentOrParentUrl }) =>
            isCurrentOrParentUrl(agentsIndex()),
        panel: AgentsPanel,
    },
    routines: {
        label: 'Routines',
        rail: { icon: CalendarClock, href: () => routinesIndex() },
        isCurrent: ({ isCurrentOrParentUrl }) =>
            isCurrentOrParentUrl(routinesIndex()),
        panel: RoutinesPanel,
    },
    settings: {
        label: 'Settings',
        rail: null,
        isCurrent: ({ currentUrl, isCurrentOrParentUrl }) =>
            currentUrl.startsWith(PERSONAL_SETTINGS_PATH_PREFIX) ||
            isCurrentOrParentUrl(stackSettingsIndex()),
        panel: SettingsPanel,
    },
};
