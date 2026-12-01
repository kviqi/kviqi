import { useId } from 'react';
import InputError from '@/components/input-error';
import { QuickChoiceField } from '@/components/todos/quick-choice-field';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useNow } from '@/hooks/use-now';
import { toDateInputValue, toDateTimeLocalValue } from '@/lib/todo-helpers';
import { quickPlanDays, quickReminders } from '@/lib/todo-quick-dates';

type TTodoData = App.Actions.Todo.Data.TodoData;

export interface ITodoWhenFieldsProps {
    todo: TTodoData | null;
    errors: Record<string, string>;
}

/**
 * When a todo is: the day to do it and a reminder, each in one click or
 * picked, and a deadline. The edit dialog and the For you page share them.
 */
export function TodoWhenFields({ todo, errors }: ITodoWhenFieldsProps) {
    const now = useNow();
    const deadlineId = useId();

    return (
        <div className="flex flex-col gap-5">
            <QuickChoiceField
                label="Do it"
                name="todo_date"
                defaultValue={toDateInputValue(todo?.todo_date)}
                choices={now ? quickPlanDays(now) : []}
                pickType="date"
                pickLabel="Pick a date"
                error={errors.todo_date}
            />
            <div className="flex flex-col gap-2">
                <Label
                    htmlFor={deadlineId}
                    className="text-[13px] font-semibold"
                >
                    Deadline
                </Label>
                <Input
                    id={deadlineId}
                    name="deadline"
                    type="date"
                    defaultValue={toDateInputValue(todo?.deadline)}
                    className="h-10"
                />
                <InputError message={errors.deadline} />
            </div>
            <QuickChoiceField
                label="Remind me"
                name="remind_at"
                defaultValue={toDateTimeLocalValue(todo?.remind_at)}
                choices={now ? quickReminders(now) : []}
                pickType="datetime-local"
                pickLabel="Pick a time"
                error={errors.remind_at}
            />
            <p className="-mt-3 text-xs text-muted-foreground">
                A reminder moves it to Upcoming until then.
            </p>
        </div>
    );
}
