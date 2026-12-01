import { ForYouTodoRow } from '@/components/for-you/for-you-todo-row';
import { todoDueDate } from '@/components/todos/todo-dates';
import { TodosGroupSection } from '@/components/todos/todos-group-section';
import { useNow } from '@/hooks/use-now';
import { groupByDue } from '@/lib/due-groups';
import { todoItemKey } from '@/lib/for-you';
import type { TForYouTodo } from '@/lib/for-you';

export interface IForYouTodoListProps {
    todos: TForYouTodo[];
    /** Group by when each is due; otherwise keep the server's order. */
    isGrouped: boolean;
    selectedKey: string | null;
    busyId: string | null;
    onSelect(entry: TForYouTodo): void;
    onToggle(entry: TForYouTodo): void;
}

/**
 * The person's todos, grouped Overdue, Today, This week, Later and No date by
 * the deadline or plan date, whichever comes first. Before hydration the
 * browser's "today" is unknown, so it is one list.
 */
export function ForYouTodoList({
    todos,
    isGrouped,
    selectedKey,
    busyId,
    onSelect,
    onToggle,
}: IForYouTodoListProps) {
    const now = useNow();

    const renderRow = (entry: TForYouTodo) => (
        <ForYouTodoRow
            key={entry.todo.public_id}
            entry={entry}
            isSelected={selectedKey === todoItemKey(entry)}
            isBusy={busyId === entry.todo.public_id}
            onSelect={() => onSelect(entry)}
            onToggle={() => onToggle(entry)}
        />
    );

    if (!isGrouped || now === null) {
        return (
            <section aria-label="Todos">
                <ul className="space-y-0.5">{todos.map(renderRow)}</ul>
            </section>
        );
    }

    return (
        <div>
            {groupByDue(todos, (entry) => todoDueDate(entry.todo), now).map(
                ({ group, label, items }) => (
                    <TodosGroupSection
                        key={group}
                        label={label}
                        count={items.length}
                        isOverdue={group === 'overdue'}
                    >
                        {items.map(renderRow)}
                    </TodosGroupSection>
                ),
            )}
        </div>
    );
}
