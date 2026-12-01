import { ListChecks, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { MIN_TASK_QUERY_LENGTH, useTaskSearch } from '@/hooks/use-task-search';

export interface IRoutineTaskPickerProps {
    /** The picked task's title, or null while none is picked. */
    title: string | null;
    onPick(task: { publicId: string; title: string } | null): void;
    /** The routine's scope: only its tasks are searched. */
    scopePublicId: string | null;
}

/**
 * Finds a task by its title, inside the routine's scope when it has one, and
 * picks it; a picked one shows with a way to change it.
 */
export function RoutineTaskPicker({
    title,
    onPick,
    scopePublicId,
}: IRoutineTaskPickerProps) {
    const search = useTaskSearch(scopePublicId);

    if (title !== null) {
        return (
            <div className="flex min-h-11 items-center gap-2 rounded-lg border border-border px-3 text-sm sm:min-h-[38px]">
                <ListChecks
                    className="size-4 shrink-0 text-muted-foreground"
                    aria-hidden
                />
                <span className="min-w-0 flex-1 truncate">{title}</span>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    className="size-8"
                    aria-label="Pick another task"
                    onClick={() => onPick(null)}
                >
                    <X aria-hidden />
                </Button>
            </div>
        );
    }

    const query = search.query.trim();
    const { tasks } = search;

    return (
        <div className="grid gap-1.5">
            <Input
                id="routine-delivery-task"
                type="search"
                placeholder="Search tasks by title"
                value={search.query}
                onChange={(event) => search.setQuery(event.target.value)}
                autoComplete="off"
            />
            {query.length >= MIN_TASK_QUERY_LENGTH ? (
                <ul
                    aria-label="Matching tasks"
                    aria-busy={search.isLoading}
                    className="max-h-48 overflow-y-auto rounded-lg border border-border p-1"
                >
                    {tasks.length === 0 ? (
                        <li className="px-2.5 py-2 text-[13px] text-muted-foreground">
                            {search.isLoading
                                ? 'Searching…'
                                : 'No tasks found.'}
                        </li>
                    ) : (
                        tasks.map((task) => (
                            <li key={task.public_id}>
                                <button
                                    type="button"
                                    onClick={() =>
                                        onPick({
                                            publicId: task.public_id,
                                            title: task.title,
                                        })
                                    }
                                    className="flex min-h-11 w-full flex-col items-start justify-center rounded-[7px] px-2.5 py-1 text-left text-sm hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:min-h-9"
                                >
                                    <span className="w-full truncate">
                                        {task.title}
                                    </span>
                                    {task.subtitle ? (
                                        <span className="w-full truncate text-[12.5px] text-muted-foreground">
                                            {task.subtitle}
                                        </span>
                                    ) : null}
                                </button>
                            </li>
                        ))
                    )}
                </ul>
            ) : (
                <span className="text-[12.5px] text-muted-foreground">
                    Type at least 3 letters.
                </span>
            )}
        </div>
    );
}
