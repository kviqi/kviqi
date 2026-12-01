import { ChevronDown } from 'lucide-react';
import type { ReactNode } from 'react';
import { useId, useState } from 'react';
import { cn } from '@/lib/utils';

export interface ITodosGroupSectionProps {
    label: string;
    count: number;
    isOverdue?: boolean;
    children: ReactNode;
}

/** A due group in the Todos list, with its count; folds away on click. */
export function TodosGroupSection({
    label,
    count,
    isOverdue = false,
    children,
}: ITodosGroupSectionProps) {
    const [isOpen, setIsOpen] = useState(true);
    const listId = useId();

    return (
        <section aria-label={label}>
            <h2 className="pt-3.5 pb-1">
                <button
                    type="button"
                    aria-expanded={isOpen}
                    aria-controls={listId}
                    onClick={() => setIsOpen((open) => !open)}
                    className="flex min-h-11 items-center gap-2 rounded-[7px] px-1.5 text-[13px] font-semibold focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:min-h-7"
                >
                    <ChevronDown
                        className={cn(
                            'size-3 text-muted-foreground transition-transform',
                            !isOpen && '-rotate-90',
                        )}
                        strokeWidth={2.4}
                        aria-hidden
                    />
                    <span
                        className={cn(
                            isOverdue ? 'text-destructive' : 'text-foreground',
                        )}
                    >
                        {label}
                    </span>
                    <span className="font-medium text-muted-foreground">
                        {count}
                    </span>
                </button>
            </h2>
            <ul id={listId} hidden={!isOpen}>
                {children}
            </ul>
        </section>
    );
}
