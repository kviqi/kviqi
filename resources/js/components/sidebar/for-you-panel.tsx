import { usePage } from '@inertiajs/react';
import {
    Archive,
    Bot,
    CalendarClock,
    CircleAlert,
    CircleCheck,
    CircleDot,
    Inbox,
    List,
    Plus,
    Sun,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import { ForYouNextUp } from '@/components/sidebar/for-you-next-up';
import { ForYouPanelLink } from '@/components/sidebar/for-you-panel-link';
import { ForYouProjectLinks } from '@/components/sidebar/for-you-project-links';
import { SidebarPanelAction } from '@/components/sidebar/sidebar-panel-action';
import { SidebarPanelGroup } from '@/components/sidebar/sidebar-panel-group';
import { SidebarPanelHeader } from '@/components/sidebar/sidebar-panel-header';
import { TodoFormModal } from '@/components/todos/todo-form-modal';
import { reloadNextTodo } from '@/lib/reload-next-todo';

type TForYouCounts = App.Actions.ForYou.Data.ForYouCountsData;

/**
 * For you: "+" for a new todo, then every view with how much it holds, what
 * waits on the person, their todos, their updates, each project with open
 * todos, and the todo to do next.
 */
export function ForYouPanel() {
    const { for_you_counts: counts, activity_unread_count: unreadCount } =
        usePage<{ for_you_counts?: TForYouCounts }>().props;
    const [formOpen, setFormOpen] = useState(false);

    return (
        <>
            <SidebarPanelHeader
                title="For you"
                action={
                    <SidebarPanelAction
                        label="Add todo"
                        icon={Plus}
                        onClick={() => setFormOpen(true)}
                    />
                }
            />
            <nav
                aria-label="For you"
                className="min-h-0 flex-1 space-y-3 overflow-y-auto px-2.5 pt-1 pb-4"
            >
                <ul className="space-y-0.5">
                    <ForYouPanelLink
                        view="everything"
                        icon={Inbox}
                        count={counts?.everything}
                    >
                        Everything
                    </ForYouPanelLink>
                    <ForYouPanelLink
                        view="needs_you"
                        icon={CircleAlert}
                        count={counts?.needs_you}
                        isUrgent
                    >
                        Needs you
                    </ForYouPanelLink>
                    <ForYouPanelLink
                        view="unread"
                        icon={CircleDot}
                        count={unreadCount}
                    >
                        Unread
                    </ForYouPanelLink>
                </ul>
                <SidebarPanelGroup title="Todos">
                    <ForYouPanelLink
                        view="today"
                        icon={Sun}
                        count={counts?.today}
                    >
                        Today
                    </ForYouPanelLink>
                    <ForYouPanelLink
                        view="upcoming"
                        icon={CalendarClock}
                        count={counts?.upcoming}
                    >
                        Upcoming
                    </ForYouPanelLink>
                    <ForYouPanelLink
                        view="no_date"
                        icon={List}
                        count={counts?.no_date}
                    >
                        No date
                    </ForYouPanelLink>
                    <ForYouPanelLink view="done" icon={CircleCheck}>
                        Done
                    </ForYouPanelLink>
                </SidebarPanelGroup>
                <SidebarPanelGroup title="Updates">
                    <ForYouPanelLink
                        view="people"
                        icon={Users}
                        count={counts?.people}
                    >
                        From people
                    </ForYouPanelLink>
                    <ForYouPanelLink
                        view="agents"
                        icon={Bot}
                        count={counts?.agents}
                    >
                        From agents
                    </ForYouPanelLink>
                    <ForYouPanelLink view="cleared" icon={Archive}>
                        Cleared
                    </ForYouPanelLink>
                </SidebarPanelGroup>
                <ForYouProjectLinks projects={counts?.projects ?? []} />
            </nav>
            <ForYouNextUp />
            <TodoFormModal
                open={formOpen}
                onOpenChange={setFormOpen}
                onSuccess={reloadNextTodo}
            />
        </>
    );
}
