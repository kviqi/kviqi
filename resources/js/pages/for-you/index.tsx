import { Head, setLayoutProps } from '@inertiajs/react';
import { useState } from 'react';
import { ForYouDetailPane } from '@/components/for-you/for-you-detail-pane';
import { ForYouEmptyState } from '@/components/for-you/for-you-empty-state';
import { ForYouHeader } from '@/components/for-you/for-you-header';
import type { TForYouShow } from '@/components/for-you/for-you-header';
import { ForYouList } from '@/components/for-you/for-you-list';
import { DeleteTodoDialog } from '@/components/todos/delete-todo-dialog';
import { TodoFormModal } from '@/components/todos/todo-form-modal';
import { useForYouActions } from '@/hooks/use-for-you-actions';
import { useForYouReminderRefresh } from '@/hooks/use-for-you-reminder-refresh';
import { useForYouSelection } from '@/hooks/use-for-you-selection';
import { useTodoMutations } from '@/hooks/use-todo-mutations';
import {
    FOR_YOU_VIEWS,
    forYouUrl,
    groupItemKey,
    isGroupNew,
} from '@/lib/for-you';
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
 * The For you page: one slim row for each task that changed, the person's
 * own todos, what they put off and what they are done with, with the open
 * row in full beside the list.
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
    const { selectedKey, selected, select, clear } = useForYouSelection(
        data,
        view,
    );
    const { busyId, toggle, handleMutated } = useTodoMutations();
    const actions = useForYouActions();
    useForYouReminderRefresh();
    const isOnlyNew = view === 'inbox' && show === 'new';
    const newCount = data.groups.filter(isGroupNew).length;
    const groups = isOnlyNew
        ? data.groups.filter(
              (group) =>
                  isGroupNew(group) || groupItemKey(group) === selectedKey,
          )
        : data.groups;
    const isEmpty = groups.length + data.todos.length === 0;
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
                        totalCount={data.groups.length}
                        newCount={newCount}
                        show={show}
                        onShowChange={setShow}
                        onAddTodo={() => openEditor()}
                    />
                    {isEmpty ? (
                        <ForYouEmptyState
                            view={view}
                            isOnlyNew={isOnlyNew}
                            onAddTodo={() => openEditor()}
                        />
                    ) : (
                        <ForYouList
                            groups={groups}
                            todos={data.todos}
                            view={view}
                            selectedKey={selectedKey}
                            busyTodoId={busyId}
                            onSelect={select}
                            onToggleTodo={toggle}
                            actions={actions}
                        />
                    )}
                </div>
                <ForYouDetailPane
                    selected={selected}
                    view={view}
                    busyTodoId={busyId}
                    onClose={clear}
                    actions={actions}
                    handlers={{
                        onToggleTodo: toggle,
                        onDeleteTodo: setDeletingTodo,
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
