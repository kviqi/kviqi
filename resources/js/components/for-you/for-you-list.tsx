import { router } from '@inertiajs/react';
import { ForYouLineRow } from '@/components/for-you/for-you-line-row';
import { ForYouNeedsCard } from '@/components/for-you/for-you-needs-card';
import { ForYouSection } from '@/components/for-you/for-you-section';
import { ForYouTodoList } from '@/components/for-you/for-you-todo-list';
import { Button } from '@/components/ui/button';
import { lineItemKey, todoItemKey } from '@/lib/for-you';
import type { TForYouData, TForYouView } from '@/lib/for-you';
import { archiveAll } from '@/routes/activity';

/** What the tray above the list shows. */
export type TForYouShow = 'all' | 'todos' | 'updates';

/** Views whose todos are grouped by when they are due. */
const GROUPED_VIEWS: TForYouView[] = ['everything', 'unread', 'today'];

export interface IForYouListProps {
    data: TForYouData;
    view: TForYouView;
    show: TForYouShow;
    selectedKey: string | null;
    busyTodoId: string | null;
    onSelect(key: string): void;
    onToggleTodo(entry: TForYouData['todos'][number]): void;
}

/**
 * The page's list: what waits on the person, their todos, then updates that
 * are only to read. Each part shows only when it has something in it.
 */
export function ForYouList({
    data,
    view,
    show,
    selectedKey,
    busyTodoId,
    onSelect,
    onToggleTodo,
}: IForYouListProps) {
    const showsTodoParts = show !== 'updates';
    const showsUpdates = show !== 'todos' && data.updates.length > 0;
    const canClearUpdates = view !== 'cleared';

    return (
        <div className="flex flex-col gap-5">
            {showsTodoParts && data.needs.length > 0 ? (
                <ForYouSection
                    title="Needs you"
                    count={data.needs.length}
                    isUrgent
                >
                    <ul className="flex flex-col gap-2">
                        {data.needs.map((line) => (
                            <ForYouNeedsCard
                                key={line.id}
                                line={line}
                                isSelected={selectedKey === lineItemKey(line)}
                                onSelect={() => onSelect(lineItemKey(line))}
                            />
                        ))}
                    </ul>
                </ForYouSection>
            ) : null}

            {showsTodoParts && data.todos.length > 0 ? (
                <ForYouTodoList
                    todos={data.todos}
                    isGrouped={GROUPED_VIEWS.includes(view)}
                    selectedKey={selectedKey}
                    busyId={busyTodoId}
                    onSelect={(entry) => onSelect(todoItemKey(entry))}
                    onToggle={onToggleTodo}
                />
            ) : null}

            {showsUpdates ? (
                <ForYouSection
                    title={view === 'cleared' ? 'Cleared' : 'Updates'}
                    count={data.updates.length}
                    action={
                        canClearUpdates ? (
                            <Button
                                variant="ghost"
                                size="sm"
                                className="min-h-11 text-muted-foreground md:min-h-8"
                                onClick={() =>
                                    router.post(
                                        archiveAll.url(),
                                        {
                                            ids: data.updates.map(
                                                (line) => line.id,
                                            ),
                                        },
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                Clear all
                            </Button>
                        ) : null
                    }
                >
                    <ul className="space-y-0.5">
                        {data.updates.map((line) => (
                            <ForYouLineRow
                                key={line.id}
                                line={line}
                                isSelected={selectedKey === lineItemKey(line)}
                                onSelect={() => onSelect(lineItemKey(line))}
                            />
                        ))}
                    </ul>
                </ForYouSection>
            ) : null}
        </div>
    );
}
