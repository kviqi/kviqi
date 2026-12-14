import {
    Bell,
    Bot,
    CalendarClock,
    Cable,
    Cpu,
    Download,
    FolderGit2,
    GitBranch,
    Mail,
    Palette,
    PanelsTopLeft,
    Plug,
    ShieldCheck,
    Sparkles,
    UserRound,
    Users,
} from 'lucide-react';
import { edit as editAiSettings } from '@/routes/ai-settings';
import { edit as editAppearance } from '@/routes/appearance';
import { show as showConnectAi } from '@/routes/connect-ai';
import { index as connectionsIndex } from '@/routes/connections';
import { index as exportsIndex } from '@/routes/exports';
import { edit as editGitHubSettings } from '@/routes/github-settings';
import { edit as editInterface } from '@/routes/interface';
import { edit as editMailSettings } from '@/routes/mail-settings';
import { index as membersIndex } from '@/routes/members';
import { edit as editNotificationSettings } from '@/routes/notifications-settings';
import { index as presetsIndex } from '@/routes/personality-presets';
import { edit as editProfile } from '@/routes/profile';
import { index as repositoriesIndex } from '@/routes/repositories';
import { edit as editRoutineSettings } from '@/routes/routine-settings';
import { index as runtimesIndex } from '@/routes/runtimes';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

/** Your own settings, under `/settings`. */
export const ACCOUNT_SETTINGS_NAV_ITEMS: NavItem[] = [
    { title: 'Profile', href: editProfile(), icon: UserRound },
    { title: 'Security', href: editSecurity(), icon: ShieldCheck },
    { title: 'Appearance', href: editAppearance(), icon: Palette },
    { title: 'Interface', href: editInterface(), icon: PanelsTopLeft },
    { title: 'Notifications', href: editNotificationSettings(), icon: Bell },
    { title: 'Connect your AI', href: showConnectAi(), icon: Plug },
];

/**
 * Workspace-wide stack settings, for stack admins. To add a section (e.g.
 * Billing): append one NavItem here and create
 * `resources/js/pages/stack-settings/<section>.tsx`.
 */
export const STACK_SETTINGS_NAV_ITEMS: NavItem[] = [
    { title: 'Members', href: membersIndex(), icon: Users },
    { title: 'AI', href: editAiSettings(), icon: Bot },
    { title: 'Mail', href: editMailSettings(), icon: Mail },
    { title: 'GitHub', href: editGitHubSettings(), icon: GitBranch },
    { title: 'Repositories', href: repositoriesIndex(), icon: FolderGit2 },
    { title: 'Runtimes', href: runtimesIndex(), icon: Cpu },
    { title: 'Connections', href: connectionsIndex(), icon: Cable },
    { title: 'Agent presets', href: presetsIndex(), icon: Sparkles },
    { title: 'Routines', href: editRoutineSettings(), icon: CalendarClock },
    { title: 'Export', href: exportsIndex(), icon: Download },
];
