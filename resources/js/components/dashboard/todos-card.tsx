import { Plus } from 'lucide-react';
import { useState } from 'react';
import { DashboardTodoRow } from '@/components/dashboard/dashboard-todo-row';
import { HomeCardLink } from '@/components/dashboard/home-card-link';
import { PageCard } from '@/components/page-card';
import { TodoFormModal } from '@/components/todos/todo-form-modal';
import { useNow } from '@/hooks/use-now';
import { useTodoMutations } from '@/hooks/use-todo-mutations';
import { index as forYouIndex } from '@/routes/for-you';

export type TDashboardTodo = App.Actions.Todo.Data.TodoData;

export interface ITodosCardProps {
    todos: TDashboardTodo[];
}

/** How many open todos Home lists; the rest wait on the Todos page. */
const VISIBLE_TODOS = 6;

/** Your open todos, soonest first, to tick off from Home. */
export function TodosCard({ todos }: ITodosCardProps) {
    const now = useNow();
    const [formOpen, setFormOpen] = useState(false);
    const { busyId, toggle, handleMutated } = useTodoMutations();

    return (
        <PageCard
            title="Today’s todos"
            note={`${todos.length} open`}
            aside={<HomeCardLink href={forYouIndex()}>All todos</HomeCardLink>}
            className="pb-2.5"
        >
            {todos.length === 0 ? (
                <p className="pt-2 text-sm text-muted-foreground">
                    Nothing on your list. Enjoy the calm, or add a todo.
                </p>
            ) : (
                <ul className="mt-1.5">
                    {todos.slice(0, VISIBLE_TODOS).map((todo) => (
                        <DashboardTodoRow
                            key={todo.public_id}
                            todo={todo}
                            now={now}
                            isBusy={busyId === todo.public_id}
                            onToggle={toggle}
                        />
                    ))}
                </ul>
            )}
            <button
                type="button"
                onClick={() => setFormOpen(true)}
                className="mt-1 flex min-h-11 items-center gap-2 rounded-[7px] text-sm text-muted-foreground transition-colors hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:min-h-[34px]"
            >
                <Plus className="size-[15px]" aria-hidden />
                Add todo
            </button>
            <TodoFormModal
                open={formOpen}
                onOpenChange={setFormOpen}
                onSuccess={handleMutated}
            />
        </PageCard>
    );
}
