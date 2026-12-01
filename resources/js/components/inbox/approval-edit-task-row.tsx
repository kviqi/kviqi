import { useId } from 'react';
import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { TASK_TITLE_MAX_LENGTH } from '@/lib/message-task';
import { cn } from '@/lib/utils';

/** One proposed task as you edit it before approving. Rows keep their order. */
export interface IEditableProposedTask {
    isSelected: boolean;
    title: string;
    description: string;
}

export interface IApprovalEditTaskRowProps {
    task: IEditableProposedTask;
    titleError?: string;
    descriptionError?: string;
    onChange(changes: Partial<IEditableProposedTask>): void;
}

/**
 * A proposed task with a tick, its title and its description. Unticked, it
 * collapses to its struck-through title, marked "Skipped".
 */
export function ApprovalEditTaskRow({
    task,
    titleError,
    descriptionError,
    onChange,
}: IApprovalEditTaskRowProps) {
    const checkboxId = useId();
    const titleLabel = task.title.trim() || 'Untitled task';

    return (
        <li
            className={cn(
                'flex gap-3 rounded-[10px] border border-border p-3',
                !task.isSelected && 'border-dashed bg-muted/50',
            )}
        >
            <Checkbox
                id={checkboxId}
                checked={task.isSelected}
                onCheckedChange={(checked) =>
                    onChange({ isSelected: checked === true })
                }
                aria-label={`Create “${titleLabel}”`}
                className={cn('size-[18px]', task.isSelected && 'mt-2.5')}
            />
            {task.isSelected ? (
                <div className="grid min-w-0 flex-1 gap-1.5">
                    <Input
                        value={task.title}
                        required
                        maxLength={TASK_TITLE_MAX_LENGTH}
                        aria-label="Title"
                        aria-invalid={titleError ? true : undefined}
                        onChange={(event) =>
                            onChange({ title: event.target.value })
                        }
                        className="font-semibold"
                    />
                    <InputError message={titleError} />
                    <Textarea
                        value={task.description}
                        rows={task.description === '' ? 1 : 2}
                        placeholder="Description (optional)"
                        aria-label="Description"
                        aria-invalid={descriptionError ? true : undefined}
                        onChange={(event) =>
                            onChange({ description: event.target.value })
                        }
                        className="min-h-9 resize-y text-[13px]"
                    />
                    <InputError message={descriptionError} />
                </div>
            ) : (
                <>
                    <label
                        htmlFor={checkboxId}
                        className="min-w-0 flex-1 truncate text-sm text-muted-foreground line-through"
                    >
                        {titleLabel}
                    </label>
                    <span className="shrink-0 text-xs text-muted-foreground">
                        Skipped
                    </span>
                </>
            )}
        </li>
    );
}
