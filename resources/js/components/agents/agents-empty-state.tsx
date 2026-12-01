import { Bot, Plus } from 'lucide-react';
import { Button } from '@/components/ui/button';

export interface IAgentsEmptyStateProps {
    canCreate: boolean;
    onCreate(): void;
}

/** The Agents page before you have any agents. */
export function AgentsEmptyState({
    canCreate,
    onCreate,
}: IAgentsEmptyStateProps) {
    return (
        <div className="flex flex-col items-center rounded-xl border border-border bg-muted/40 px-6 py-10 text-center">
            <span className="flex size-12 items-center justify-center rounded-xl bg-background text-muted-foreground">
                <Bot className="size-6" strokeWidth={1.8} aria-hidden />
            </span>
            <h2 className="mt-3 text-base font-bold">No agents yet</h2>
            <p className="mt-1 max-w-sm text-sm text-muted-foreground">
                An agent picks up tasks you assign to it and works on them on
                your machine, with your own tools.
            </p>
            <Button
                type="button"
                onClick={onCreate}
                disabled={!canCreate}
                className="mt-4 h-11 md:h-9"
            >
                <Plus aria-hidden />
                Create agent
            </Button>
            {canCreate ? null : (
                <p className="mt-2 text-[13px] text-muted-foreground">
                    Connect this computer first, as shown above.
                </p>
            )}
        </div>
    );
}
