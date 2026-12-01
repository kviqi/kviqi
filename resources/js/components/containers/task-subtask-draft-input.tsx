import { Plus } from 'lucide-react';

export interface ITaskSubtaskDraftInputProps {
    value: string;
    onChange(value: string): void;
    /** Enter adds the subtask without submitting the sheet's form. */
    onCommit(): void;
}

export function TaskSubtaskDraftInput({
    value,
    onChange,
    onCommit,
}: ITaskSubtaskDraftInputProps) {
    return (
        <div className="flex h-[38px] items-center gap-2.5 rounded-lg px-2 focus-within:bg-muted/60 focus-within:ring-2 focus-within:ring-ring">
            <Plus
                className="size-[17px] shrink-0 text-muted-foreground"
                aria-hidden
            />
            <input
                type="text"
                aria-label="New subtask title"
                value={value}
                onChange={(event) => onChange(event.target.value)}
                onKeyDown={(event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        onCommit();
                    }
                }}
                placeholder="Add a subtask and press Enter"
                className="min-w-0 flex-1 border-0 bg-transparent text-[14.5px] text-foreground outline-none placeholder:text-muted-foreground"
            />
        </div>
    );
}
