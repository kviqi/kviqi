import { useId } from 'react';
import { MenuInput } from '@/components/menu-input';
import { DropdownMenuLabel } from '@/components/ui/dropdown-menu';

export interface ITaskDueDateMenuFieldProps {
    /** `YYYY-MM-DD`, or empty for no date. */
    value: string;
    onChange(value: string): void;
    /** Enter in the field, when the menu applies the date on demand. */
    onSubmit?(): void;
}

/** "Due date" and a date field, at the top of a due-date menu. */
export function TaskDueDateMenuField({
    value,
    onChange,
    onSubmit,
}: ITaskDueDateMenuFieldProps) {
    const inputId = useId();

    return (
        <>
            <DropdownMenuLabel className="text-xs font-semibold text-muted-foreground">
                <label htmlFor={inputId}>Due date</label>
            </DropdownMenuLabel>
            <div className="px-2 pb-1.5">
                <MenuInput
                    id={inputId}
                    type="date"
                    autoFocus
                    value={value}
                    onChange={(event) => onChange(event.target.value)}
                    onKeyDown={(event) => {
                        if (event.key === 'Enter' && onSubmit) {
                            event.preventDefault();
                            onSubmit();
                        }
                    }}
                    className="h-9"
                />
            </div>
        </>
    );
}
