import { CheckCheck } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { TForYouView } from '@/lib/for-you';

const EMPTY_TEXT: Record<TForYouView, string> = {
    inbox: 'Nothing new on your tasks. When someone or an agent changes one, it shows here as one row.',
    later: 'Nothing put off. Use the clock on a row to be reminded later.',
    todos: 'No todos. Add one to plan what comes next.',
    done: 'Rows you mark done and todos you finish show here.',
};

export interface IForYouEmptyStateProps {
    view: TForYouView;
    /** Only new rows are shown, and none are new. */
    isOnlyNew: boolean;
    onAddTodo(): void;
}

/** An empty list: all clear, and a way to add a todo. */
export function ForYouEmptyState({
    view,
    isOnlyNew,
    onAddTodo,
}: IForYouEmptyStateProps) {
    return (
        <div className="flex flex-col items-center gap-2 rounded-xl border border-dashed px-6 py-12 text-center">
            <CheckCheck className="size-5 text-muted-foreground" aria-hidden />
            <p className="text-sm font-medium">All clear</p>
            <p className="max-w-sm text-[13px] text-muted-foreground">
                {isOnlyNew ? "You've read everything." : EMPTY_TEXT[view]}
            </p>
            {view === 'todos' ? (
                <Button
                    variant="outline"
                    size="sm"
                    className="mt-2"
                    onClick={onAddTodo}
                >
                    Add todo
                </Button>
            ) : null}
        </div>
    );
}
