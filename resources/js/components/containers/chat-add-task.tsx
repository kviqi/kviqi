import { Plus } from 'lucide-react';
import type { ITaskChip } from '@/components/containers/task-ask-agent-chips';
import { MenuInput } from '@/components/menu-input';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { MIN_TASK_QUERY_LENGTH, useTaskSearch } from '@/hooks/use-task-search';

export interface IChatAddTaskProps {
    /** Tasks the chat is already about, which the results leave out. */
    attachedPublicIds: string[];
    disabled?: boolean;
    onAdd(task: ITaskChip): void;
}

/** "+ Add task": finds any task you can see by its title and adds it. */
export function ChatAddTask({
    attachedPublicIds,
    disabled = false,
    onAdd,
}: IChatAddTaskProps) {
    const search = useTaskSearch(null);
    const query = search.query.trim();
    const tasks = search.tasks.filter(
        (task) => !attachedPublicIds.includes(task.public_id),
    );

    return (
        <DropdownMenu onOpenChange={(open) => !open && search.setQuery('')}>
            <DropdownMenuTrigger asChild disabled={disabled}>
                <button
                    type="button"
                    className="inline-flex h-7 items-center gap-1 rounded-[7px] border border-dashed border-border px-2 text-[12.5px] font-medium text-muted-foreground transition-colors hover:border-muted-foreground/60 hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50 pointer-coarse:h-9"
                >
                    <Plus className="size-3.5" aria-hidden />
                    Add task
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="start"
                collisionPadding={12}
                className="w-80 rounded-xl p-1.5"
            >
                <div className="p-1">
                    <MenuInput
                        aria-label="Find a task"
                        placeholder="Find a task by its title"
                        value={search.query}
                        onChange={(event) =>
                            search.setQuery(event.target.value)
                        }
                        autoComplete="off"
                        className="h-8"
                    />
                </div>
                <div
                    aria-busy={search.isLoading}
                    className="max-h-72 overflow-y-auto"
                >
                    {tasks.map((task) => (
                        <DropdownMenuItem
                            key={task.public_id}
                            onSelect={() =>
                                onAdd({
                                    public_id: task.public_id,
                                    title: task.title,
                                })
                            }
                            className="flex-col items-start gap-0"
                        >
                            <span className="w-full truncate">
                                {task.title}
                            </span>
                            {task.subtitle ? (
                                <span className="w-full truncate text-[12.5px] text-muted-foreground">
                                    {task.subtitle}
                                </span>
                            ) : null}
                        </DropdownMenuItem>
                    ))}
                    {tasks.length === 0 ? (
                        <p className="px-2 py-3 text-sm text-muted-foreground">
                            {searchHint(query, search.isLoading)}
                        </p>
                    ) : null}
                </div>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

/** What the empty results say: type more, searching, or nothing found. */
function searchHint(query: string, isLoading: boolean): string {
    if (query.length < MIN_TASK_QUERY_LENGTH) {
        return `Type at least ${MIN_TASK_QUERY_LENGTH} letters.`;
    }

    return isLoading ? 'Searching…' : `No tasks match “${query}”.`;
}
