import { Link } from '@inertiajs/react';
import {
    Files,
    LayoutDashboard,
    ListChecks,
    MessageSquare,
    Sparkles,
    StickyNote,
} from 'lucide-react';
import type { ComponentType } from 'react';
import type { TContainerData } from '@/components/containers/types';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';
import {
    show as showContainer,
    tasks as containerTasks,
} from '@/routes/containers';
import { show as containerAsk } from '@/routes/containers/ask';
import { show as containerChat } from '@/routes/containers/channel';
import { index as containerFiles } from '@/routes/containers/files';
import { index as containerNotes } from '@/routes/containers/notes';

interface IProjectTabsProps {
    container: TContainerData;
}

interface ITab {
    label: string;
    href: string;
    icon: ComponentType<{ className?: string; 'aria-hidden'?: boolean }>;
    count?: number;
    /** Whether it is the page open now; by default, its address or one under it. */
    isCurrent?: boolean;
}

/**
 * A project's pages, as tabs under its header: Overview, Tasks, Notice
 * board, Chat, Files and Ask. A sprint or list has only Tasks and Files,
 * its own address being its tasks. The current one is the page open now.
 */
export function ProjectTabs({ container }: IProjectTabsProps) {
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
    const showUrl = showContainer.url(container.public_id);
    const tasksUrl = containerTasks.url(container.public_id);
    const filesTab: ITab = {
        label: 'Files',
        href: containerFiles.url(container.public_id),
        icon: Files,
    };
    const tabs: ITab[] =
        container.type !== 'project'
            ? [
                  {
                      label: 'Tasks',
                      href: tasksUrl,
                      icon: ListChecks,
                      count: container.open_task_count,
                      isCurrent:
                          isCurrentUrl(showUrl) ||
                          isCurrentOrParentUrl(tasksUrl),
                  },
                  filesTab,
              ]
            : [
                  {
                      label: 'Overview',
                      href: showUrl,
                      icon: LayoutDashboard,
                      // The overview is the project's own address, a parent of every other tab.
                      isCurrent: isCurrentUrl(showUrl),
                  },
                  {
                      label: 'Tasks',
                      href: tasksUrl,
                      icon: ListChecks,
                      count: container.open_task_count,
                  },
                  {
                      label: 'Notice board',
                      href: containerNotes.url(container.public_id),
                      icon: StickyNote,
                  },
                  {
                      label: 'Chat',
                      href: containerChat.url(container.public_id),
                      icon: MessageSquare,
                  },
                  filesTab,
                  {
                      label: 'Ask',
                      href: containerAsk.url(container.public_id),
                      icon: Sparkles,
                  },
              ];

    return (
        <nav
            aria-label="Project"
            className="mt-3 flex gap-5 overflow-x-auto border-b border-border"
        >
            {tabs.map((tab) => {
                const isCurrent =
                    tab.isCurrent ?? isCurrentOrParentUrl(tab.href);
                const Icon = tab.icon;

                return (
                    <Link
                        key={tab.label}
                        href={tab.href}
                        aria-current={isCurrent ? 'page' : undefined}
                        className={cn(
                            '-mb-px inline-flex h-9 shrink-0 items-center gap-1.5 border-b-2 px-1 text-sm font-medium whitespace-nowrap text-muted-foreground transition-colors hover:text-foreground',
                            isCurrent
                                ? 'border-primary font-semibold text-foreground'
                                : 'border-transparent',
                        )}
                    >
                        <Icon className="size-[15px]" aria-hidden />
                        {tab.label}
                        {tab.count !== undefined ? (
                            <span className="rounded-full bg-muted px-1.5 text-xs font-semibold text-muted-foreground">
                                {tab.count}
                            </span>
                        ) : null}
                    </Link>
                );
            })}
        </nav>
    );
}
