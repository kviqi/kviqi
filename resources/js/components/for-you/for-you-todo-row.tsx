import { Check, RotateCcw } from 'lucide-react';
import { ContainerDot } from '@/components/containers/container-dot';
import { ForYouIconButton } from '@/components/for-you/for-you-icon-button';
import { ForYouRemindMenu } from '@/components/for-you/for-you-remind-menu';
import { ForYouRow } from '@/components/for-you/for-you-row';
import { TodoWhen } from '@/components/todos/todo-when';
import type { IUseForYouActionsReturn } from '@/hooks/use-for-you-actions';
import { useNow } from '@/hooks/use-now';
import type { TTodoData } from '@/lib/for-you';

export interface IForYouTodoRowProps {
    todo: TTodoData;
    isSelected: boolean;
    isBusy: boolean;
    onSelect(): void;
    onToggle(): void;
    actions: IUseForYouActionsReturn;
}

/** One of the person's todos as a slim row, with when it is due. */
export function ForYouTodoRow({
    todo,
    isSelected,
    isBusy,
    onSelect,
    onToggle,
    actions,
}: IForYouTodoRowProps) {
    const now = useNow();

    return (
        <ForYouRow
            isSelected={isSelected}
            isNew={false}
            onSelect={onSelect}
            author={{ name: null, isAgent: false }}
            title={todo.title}
            latest={
                <span className="truncate">
                    {todo.description ?? (todo.task ? todo.task.title : '')}
                </span>
            }
            project={
                todo.task ? (
                    <>
                        <ContainerDot
                            publicId={todo.task.main_container.public_id}
                        />
                        <span className="truncate">
                            {todo.task.main_container.name}
                        </span>
                    </>
                ) : null
            }
            time={<TodoWhen todo={todo} now={now} isCompact />}
            actions={
                todo.is_completed ? (
                    <ForYouIconButton
                        icon={RotateCcw}
                        label="Reopen"
                        disabled={isBusy}
                        onClick={onToggle}
                    />
                ) : (
                    <>
                        <ForYouRemindMenu
                            onPick={(at) => actions.remindTodo(todo, at)}
                            onBringBack={
                                todo.is_snoozed
                                    ? () => actions.remindTodo(todo, null)
                                    : undefined
                            }
                            bringBackLabel="Back to todos now"
                        />
                        <ForYouIconButton
                            icon={Check}
                            label="Done"
                            isOutlined
                            disabled={isBusy}
                            onClick={onToggle}
                        />
                    </>
                )
            }
        />
    );
}
