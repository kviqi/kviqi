import { router, usePage } from '@inertiajs/react';
import { CalendarClock, Plus, Users } from 'lucide-react';
import { SidebarPanelAction } from '@/components/sidebar/sidebar-panel-action';
import { SidebarPanelHeader } from '@/components/sidebar/sidebar-panel-header';
import { SidebarPanelLink } from '@/components/sidebar/sidebar-panel-link';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { usePageQuery } from '@/hooks/use-page-query';
import { useRoutineSheet } from '@/hooks/use-routine-sheet';
import { canManageStack } from '@/lib/can-manage-stack';
import { index as routinesIndex } from '@/routes/routines';

/**
 * Routines: a "+" for a new one, then your routines and, for a stack admin,
 * everyone's.
 */
export function RoutinesPanel() {
    const { auth } = usePage().props;
    const { isCurrentUrl } = useCurrentUrl();
    const sheet = useRoutineSheet();
    const showsAll = usePageQuery().has('all');
    const isListPage = isCurrentUrl(routinesIndex());

    const openNew = (): void => {
        if (isListPage) {
            sheet.open('new');

            return;
        }

        router.visit(routinesIndex({ query: { new: 1 } }));
    };

    return (
        <>
            <SidebarPanelHeader
                title="Routines"
                action={
                    <SidebarPanelAction
                        label="New routine"
                        icon={Plus}
                        onClick={openNew}
                    />
                }
            />
            <nav
                aria-label="Routines"
                className="min-h-0 flex-1 overflow-y-auto px-2.5 pt-1 pb-4"
            >
                <ul className="space-y-0.5">
                    <li>
                        <SidebarPanelLink
                            href={routinesIndex()}
                            isActive={isListPage && !showsAll}
                            icon={CalendarClock}
                        >
                            Your routines
                        </SidebarPanelLink>
                    </li>
                    {canManageStack(auth.user) ? (
                        <li>
                            <SidebarPanelLink
                                href={routinesIndex({ query: { all: 1 } })}
                                isActive={isListPage && showsAll}
                                icon={Users}
                            >
                                Everyone’s
                            </SidebarPanelLink>
                        </li>
                    ) : null}
                </ul>
            </nav>
        </>
    );
}
