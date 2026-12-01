import { MousePointerClick } from 'lucide-react';
import { ForYouLineDetail } from '@/components/for-you/for-you-line-detail';
import { ForYouTodoDetail } from '@/components/for-you/for-you-todo-detail';
import type { TForYouItem, TForYouTodo } from '@/lib/for-you';

export interface IForYouDetailHandlers {
    onToggleTodo(entry: TForYouTodo): void;
    onDeleteTodo(entry: TForYouTodo): void;
    onAddTodo(taskPublicId: string): void;
}

export interface IForYouDetailProps {
    selected: TForYouItem | null;
    busyTodoId: string | null;
    handlers: IForYouDetailHandlers;
}

/** The open row in full, or a hint to open one. */
export function ForYouDetail({
    selected,
    busyTodoId,
    handlers,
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
                    Pick something in the list to read it in full and plan your
                    todo here.
                </p>
            </div>
        );
    }

    if (selected.type === 'line') {
        return (
            <ForYouLineDetail
                key={selected.line.id}
                line={selected.line}
                onAddTodo={handlers.onAddTodo}
            />
        );
    }

    return (
        <ForYouTodoDetail
            key={selected.entry.todo.public_id}
            entry={selected.entry}
            isBusy={busyTodoId === selected.entry.todo.public_id}
            onToggle={() => handlers.onToggleTodo(selected.entry)}
            onDelete={() => handlers.onDeleteTodo(selected.entry)}
        />
    );
}
