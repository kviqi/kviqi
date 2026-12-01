import { Head, setLayoutProps } from '@inertiajs/react';
import { useState } from 'react';
import { ForYouDetailPane } from '@/components/for-you/for-you-detail-pane';
import { ForYouEmptyState } from '@/components/for-you/for-you-empty-state';
import { ForYouHeader } from '@/components/for-you/for-you-header';
import { ForYouList } from '@/components/for-you/for-you-list';
import type { TForYouShow } from '@/components/for-you/for-you-list';
import { DeleteTodoDialog } from '@/components/todos/delete-todo-dialog';
import { TodoFormModal } from '@/components/todos/todo-form-modal';
import { useForYouSelection } from '@/hooks/use-for-you-selection';
import { useTodoMutations } from '@/hooks/use-todo-mutations';
import { FOR_YOU_VIEWS, forYouUrl } from '@/lib/for-you';
import type { TForYouData, TForYouView } from '@/lib/for-you';

type TTodoData = App.Actions.Todo.Data.TodoData;

interface IForYouIndexPageProps {
    view: TForYouView;
    project: string | null;
    for_you: TForYouData;
}

interface ITodoEditorState {
    open: boolean;
    taskPublicId: string | null;
}

/**
 * Everything for the person in one place: what waits on them, their todos
 * and their updates, with the open one in full beside the list.
 */
export default function ForYouIndexPage({
    view,
    project,
    for_you: data,
}: IForYouIndexPageProps) {
    const [show, setShow] = useState<TForYouShow>('all');
    const [editor, setEditor] = useState<ITodoEditorState>({
        open: false,
        taskPublicId: null,
    });
    const [deletingTodo, setDeletingTodo] = useState<TTodoData | null>(null);
    const { selectedKey, selected, select, clear } = useForYouSelection(data);
    const { busyId, toggle, handleMutated } = useTodoMutations();
    const shownTodoParts =
        show === 'updates' ? 0 : data.needs.length + data.todos.length;
    const shownUpdates = show === 'todos' ? 0 : data.updates.length;
    const isEmpty = shownTodoParts + shownUpdates === 0;
    const openEditor = (taskPublicId: string | null = null): void =>
        setEditor({ open: true, taskPublicId });

    setLayoutProps({
        breadcrumbs: [
            {
                title: FOR_YOU_VIEWS[view].title,
                href: forYouUrl(view, project),
            },
        ],
    });

    return (
        <>
            <Head title="For you" />
            <div className="flex min-h-full bg-background">
                <div className="flex min-w-0 flex-1 flex-col gap-5 px-4 pt-5 pb-8 md:px-7">
                    <ForYouHeader
                        view={view}
                        data={data}
                        show={show}
                        onShowChange={setShow}
                        onAddTodo={() => openEditor()}
                    />
                    {isEmpty ? (
                        <ForYouEmptyState
                            view={view}
                            onAddTodo={() => openEditor()}
                        />
                    ) : (
                        <ForYouList
                            data={data}
                            view={view}
                            show={show}
                            selectedKey={selectedKey}
                            busyTodoId={busyId}
                            onSelect={select}
                            onToggleTodo={(entry) => toggle(entry.todo)}
                        />
                    )}
                </div>
                <ForYouDetailPane
                    selected={selected}
                    busyTodoId={busyId}
                    onClose={clear}
                    handlers={{
                        onToggleTodo: (entry) => toggle(entry.todo),
                        onDeleteTodo: (entry) => setDeletingTodo(entry.todo),
                        onAddTodo: openEditor,
                    }}
                />
            </div>

            <TodoFormModal
                open={editor.open}
                taskPublicId={editor.taskPublicId}
                onOpenChange={(open) =>
                    setEditor((current) => ({ ...current, open }))
                }
                onSuccess={handleMutated}
            />
            <DeleteTodoDialog
                todo={deletingTodo}
                open={deletingTodo !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setDeletingTodo(null);
                    }
                }}
                onSuccess={handleMutated}
            />
        </>
    );
}
