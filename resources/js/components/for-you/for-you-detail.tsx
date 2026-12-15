import { MousePointerClick } from 'lucide-react';
import { ForYouGroupDetail } from '@/components/for-you/for-you-group-detail';
import { ForYouTodoDetail } from '@/components/for-you/for-you-todo-detail';
import type { IUseForYouActionsReturn } from '@/hooks/use-for-you-actions';
import type { TForYouItem, TForYouView, TTodoData } from '@/lib/for-you';

export interface IForYouDetailHandlers {
    onToggleTodo(todo: TTodoData): void;
    onDeleteTodo(todo: TTodoData): void;
}

export interface IForYouDetailProps {
    selected: TForYouItem | null;
    view: TForYouView;
    busyTodoId: string | null;
    handlers: IForYouDetailHandlers;
    actions: IUseForYouActionsReturn;
}

/** The open row in full, or a hint to open one. */
export function ForYouDetail({
    selected,
    view,
    busyTodoId,
    handlers,
    actions,
}: IForYouDetailProps) {
    if (selected === null) {
        return (
            <div className="flex h-full flex-col items-center justify-center gap-2 p-10 text-center">
                <MousePointerClick
                    className="size-5 text-muted-foreground"
                    aria-hidden
                />
                <p className="text-sm font-medium">Nothing open</p>
                <p className="max-w-60 text-[13px] text-muted-foreground">
                    Pick a row to read it in full. It stays in the list until
                    you mark it done.
                </p>
            </div>
        );
    }

    if (selected.type === 'group') {
        return (
            <ForYouGroupDetail
                key={selected.group.key}
                group={selected.group}
                view={view}
                actions={actions}
            />
        );
    }

    return (
        <ForYouTodoDetail
            key={selected.todo.public_id}
            todo={selected.todo}
            isBusy={busyTodoId === selected.todo.public_id}
            onToggle={() => handlers.onToggleTodo(selected.todo)}
            onDelete={() => handlers.onDeleteTodo(selected.todo)}
        />
    );
}
