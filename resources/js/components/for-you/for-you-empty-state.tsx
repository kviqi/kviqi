import { CheckCheck } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { TForYouView } from '@/lib/for-you';

const EMPTY_TEXT: Partial<Record<TForYouView, string>> = {
    needs_you: 'No agent is waiting on you.',
    unread: "You've opened everything.",
    upcoming: 'No reminders ahead.',
    done: 'Todos you finish show here.',
    people: 'Nothing from people. You see here when someone assigns or tags you, or replies to you.',
    agents: 'Nothing from agents that needs a look.',
    cleared: 'Nothing cleared yet.',
};

export interface IForYouEmptyStateProps {
    view: TForYouView;
    onAddTodo(): void;
}

/** An empty view: all clear, and a way to add a todo. */
export function ForYouEmptyState({ view, onAddTodo }: IForYouEmptyStateProps) {
    return (
        <div className="flex flex-col items-center gap-2 rounded-xl border border-dashed px-6 py-12 text-center">
            <CheckCheck className="size-5 text-muted-foreground" aria-hidden />
            <p className="text-sm font-medium">All clear</p>
            <p className="max-w-sm text-[13px] text-muted-foreground">
                {EMPTY_TEXT[view] ??
                    'Nothing here. Add a todo to plan what comes next.'}
            </p>
            <Button
                variant="outline"
                size="sm"
                className="mt-2"
                onClick={onAddTodo}
            >
                Add todo
            </Button>
        </div>
    );
}
