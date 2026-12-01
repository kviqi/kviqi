import { Plus } from 'lucide-react';
import { cn } from '@/lib/utils';

interface IAddStatusTaskButtonProps {
    statusName: string;
    onClick(): void;
    className?: string;
}

/** A quiet "Add task" row at the end of a status. */
export function AddStatusTaskButton({
    statusName,
    onClick,
    className,
}: IAddStatusTaskButtonProps) {
    return (
        <button
            type="button"
            onMouseDown={(event) => event.preventDefault()}
            onClick={onClick}
            className={cn(
                'flex h-[38px] w-full items-center gap-2.5 rounded-lg px-3.5 text-sm text-muted-foreground transition-colors outline-none hover:bg-muted/60 hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring',
                className,
            )}
            aria-label={`Add task to ${statusName}`}
        >
            <Plus aria-hidden className="size-[15px]" />
            Add task
        </button>
    );
}
