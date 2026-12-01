import { GitPullRequest } from 'lucide-react';
import { ForYouPill } from '@/components/for-you/for-you-pill';
import {
    ForYouRowButton,
    forYouRowClass,
} from '@/components/for-you/for-you-row-button';
import { TodoCheckButton } from '@/components/todos/todo-check-button';
import { TodoWhen } from '@/components/todos/todo-when';
import { useNow } from '@/hooks/use-now';
import { isTodoUnread, resultPillOf, todoDisplayTitle } from '@/lib/for-you';
import type { TForYouTodo } from '@/lib/for-you';
import { cn } from '@/lib/utils';

export interface IForYouTodoRowProps {
    entry: TForYouTodo;
    isSelected: boolean;
    isBusy: boolean;
    onSelect(): void;
    onToggle(): void;
}

/**
 * A todo, and what it came with: who wrote it, their verdict, the start of
 * what they said, its project, when it is due and its pull request. One row,
 * however many notes it came with.
 */
export function ForYouTodoRow({
    entry,
    isSelected,
    isBusy,
    onSelect,
    onToggle,
}: IForYouTodoRowProps) {
    const now = useNow();
    const { todo } = entry;
    const author = todo.comment?.author_name ?? null;
    const pill = resultPillOf(entry);

    return (
        <li className={forYouRowClass(isSelected)}>
            <span className="pt-1.5">
                <TodoCheckButton
                    title={todo.title}
                    isCompleted={todo.is_completed}
                    isBusy={isBusy}
                    onToggle={onToggle}
                />
            </span>
            <ForYouRowButton
                isSelected={isSelected}
                onSelect={onSelect}
                author={{
                    name: author,
                    isAgent: todo.comment?.author_is_agent ?? false,
                }}
                at={todo.created_at}
                headline={
                    <>
                        <span
                            className={cn(
                                'truncate text-[13px]',
                                author
                                    ? 'font-semibold'
                                    : 'text-muted-foreground',
                            )}
                        >
                            {author ?? 'Your todo'}
                        </span>
                        {pill ? <ForYouPill pill={pill} /> : null}
                        {isTodoUnread(entry) ? (
                            <span className="flex shrink-0 items-center gap-1 text-[11.5px] font-semibold text-primary">
                                <span className="size-1.5 rounded-full bg-primary" />
                                New
                            </span>
                        ) : null}
                    </>
                }
            >
                <span
                    className={cn(
                        'truncate text-[14.5px]',
                        todo.is_completed
                            ? 'text-muted-foreground line-through'
                            : 'font-medium',
                    )}
                >
                    {todoDisplayTitle(entry)}
                </span>
                {todo.comment ? (
                    <span className="truncate text-[13px] text-muted-foreground">
                        {todo.comment.body_excerpt}
                    </span>
                ) : null}
                <span className="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                    {todo.task ? (
                        <span className="truncate">
                            {todo.task.main_container.name}
                        </span>
                    ) : null}
                    <TodoWhen todo={todo} now={now} />
                    {todo.comment?.pull_request_url ? (
                        <span className="inline-flex items-center gap-1">
                            <GitPullRequest className="size-3" aria-hidden />
                            Pull request
                        </span>
                    ) : null}
                </span>
            </ForYouRowButton>
        </li>
    );
}
