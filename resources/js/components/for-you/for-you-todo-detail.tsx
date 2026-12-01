import { GitPullRequest } from 'lucide-react';
import { ForYouDetailBar } from '@/components/for-you/for-you-detail-bar';
import { ForYouDetailIntro } from '@/components/for-you/for-you-detail-intro';
import { ForYouPill } from '@/components/for-you/for-you-pill';
import { ForYouTodoForm } from '@/components/for-you/for-you-todo-form';
import { resultPillOf } from '@/lib/for-you';
import type { TForYouTodo } from '@/lib/for-you';
import { show as showTask } from '@/routes/tasks';

export interface IForYouTodoDetailProps {
    entry: TForYouTodo;
    isBusy: boolean;
    onToggle(): void;
    onDelete(): void;
}

/**
 * An open todo: what it came with in full, such as an agent's whole answer and
 * its pull request, and below it the todo's own fields.
 */
export function ForYouTodoDetail({
    entry,
    isBusy,
    onToggle,
    onDelete,
}: IForYouTodoDetailProps) {
    const { todo } = entry;
    const comment = todo.comment;
    const pill = resultPillOf(entry);
    const title = todo.task?.title ?? todo.title;

    return (
        <div className="flex min-h-full flex-col">
            <ForYouDetailBar
                project={todo.task?.main_container.name ?? null}
                title={todo.task?.title ?? null}
                openHref={todo.task ? showTask.url(todo.task.public_id) : null}
                openLabel="Open task"
            />
            <div className="flex flex-col gap-4 px-5 py-5">
                {comment ? (
                    <ForYouDetailIntro
                        author={{
                            name: comment.author_name ?? 'Someone',
                            isAgent: comment.author_is_agent,
                        }}
                        at={todo.created_at}
                        title={title}
                        body={
                            comment.is_deleted
                                ? 'This comment was deleted.'
                                : comment.body
                        }
                        aside={
                            pill ? (
                                <ForYouPill pill={pill} className="ml-auto" />
                            ) : null
                        }
                    />
                ) : (
                    <h2 className="text-[19px] leading-snug font-semibold">
                        {title}
                    </h2>
                )}
                {comment?.pull_request_url ? (
                    <a
                        href={comment.pull_request_url}
                        target="_blank"
                        rel="noreferrer"
                        className="inline-flex min-h-11 w-max items-center gap-2 rounded-lg border bg-background px-3 text-[13px] font-medium transition-colors hover:bg-muted md:min-h-9"
                    >
                        <GitPullRequest className="size-4" aria-hidden />
                        Pull request
                    </a>
                ) : null}
            </div>
            <ForYouTodoForm
                todo={todo}
                isBusy={isBusy}
                onToggle={onToggle}
                onDelete={onDelete}
            />
        </div>
    );
}
