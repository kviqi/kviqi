import { usePage } from '@inertiajs/react';
import { AlarmClock, CircleCheck, Inbox, ListTodo, Plus } from 'lucide-react';
import { useState } from 'react';
import { ForYouNextUp } from '@/components/sidebar/for-you-next-up';
import { ForYouPanelLink } from '@/components/sidebar/for-you-panel-link';
import { ForYouProjectLinks } from '@/components/sidebar/for-you-project-links';
import { SidebarPanelAction } from '@/components/sidebar/sidebar-panel-action';
import { SidebarPanelHeader } from '@/components/sidebar/sidebar-panel-header';
import { TodoFormModal } from '@/components/todos/todo-form-modal';
import { reloadNextTodo } from '@/lib/reload-next-todo';

type TForYouCounts = App.Actions.ForYou.Data.ForYouCountsData;

/**
 * For you: "+" for a new todo, then the four lists, the inbox with how many
 * tasks have something new, each project with tasks in the inbox, and the
 * todo to do next.
 */
export function ForYouPanel() {
    const { for_you_counts: counts, activity_unread_count: newCount } =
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
                        view="inbox"
                        icon={Inbox}
                        count={newCount}
                        countLabel="new"
                        isUrgent
                    >
                        Inbox
                    </ForYouPanelLink>
                    <ForYouPanelLink
                        view="later"
                        icon={AlarmClock}
                        count={counts?.later}
                    >
                        Later
                    </ForYouPanelLink>
                    <ForYouPanelLink
                        view="todos"
                        icon={ListTodo}
                        count={counts?.todos}
                    >
                        Todos
                    </ForYouPanelLink>
                    <ForYouPanelLink view="done" icon={CircleCheck}>
                        Done
                    </ForYouPanelLink>
                </ul>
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
