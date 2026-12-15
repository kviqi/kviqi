import { ForYouGroupRow } from '@/components/for-you/for-you-group-row';
import { FOR_YOU_ROW_COLUMNS } from '@/components/for-you/for-you-row';
import { ForYouTodoRow } from '@/components/for-you/for-you-todo-row';
import type { IUseForYouActionsReturn } from '@/hooks/use-for-you-actions';
import { groupItemKey, todoItemKey } from '@/lib/for-you';
import type { TForYouGroup, TForYouView, TTodoData } from '@/lib/for-you';
import { cn } from '@/lib/utils';

export interface IForYouListProps {
    groups: TForYouGroup[];
    todos: TTodoData[];
    view: TForYouView;
    selectedKey: string | null;
    busyTodoId: string | null;
    onSelect(key: string): void;
    onToggleTodo(todo: TTodoData): void;
    actions: IUseForYouActionsReturn;
}

function ListHeader({ label, time }: { label: string; time: string }) {
    return (
        <div className="flex h-8 items-center gap-2 border-y bg-muted/40 pr-2 pl-3 text-[11.5px] font-medium text-muted-foreground md:pl-4">
            <span className={cn(FOR_YOU_ROW_COLUMNS, 'min-w-0 flex-1')}>
                <span />
                <span>{label}</span>
                <span className="hidden md:block">Latest</span>
                <span className="hidden md:block">Project</span>
            </span>
            <span className="min-w-[92px] text-right">{time}</span>
        </div>
    );
}

/**
 * The open list as slim rows under one header: tasks that changed, newest
 * change first, then todos. Read and new rows stay mixed in time order.
 */
export function ForYouList({
    groups,
    todos,
    view,
    selectedKey,
    busyTodoId,
    onSelect,
    onToggleTodo,
    actions,
}: IForYouListProps) {
    return (
        <div className="-mx-4 flex flex-col gap-6 md:-mx-7">
            {groups.length > 0 ? (
                <section aria-label="Tasks">
                    <ListHeader
                        label="Task"
                        time={view === 'later' ? 'Back' : 'Updated'}
                    />
                    <ul>
                        {groups.map((group) => (
                            <ForYouGroupRow
                                key={groupItemKey(group)}
                                group={group}
                                view={view}
                                isSelected={selectedKey === groupItemKey(group)}
                                onSelect={() => onSelect(groupItemKey(group))}
                                actions={actions}
                            />
                        ))}
                    </ul>
                </section>
            ) : null}
            {todos.length > 0 ? (
                <section aria-label="Todos">
                    <ListHeader label="Todo" time="When" />
                    <ul>
                        {todos.map((todo) => (
                            <ForYouTodoRow
                                key={todo.public_id}
                                todo={todo}
                                isSelected={selectedKey === todoItemKey(todo)}
                                isBusy={busyTodoId === todo.public_id}
                                onSelect={() => onSelect(todoItemKey(todo))}
                                onToggle={() => onToggleTodo(todo)}
                                actions={actions}
                            />
                        ))}
                    </ul>
                </section>
            ) : null}
        </div>
    );
}
