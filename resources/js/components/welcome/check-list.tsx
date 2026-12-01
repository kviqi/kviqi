import { Check } from 'lucide-react';
import { cn } from '@/lib/utils';

export interface ICheckListProps {
    items: ReadonlyArray<{ title: string; text: string }>;
    className?: string;
}

/** Points with a tick, each starting with a bold few words. */
export function CheckList({ items, className }: ICheckListProps) {
    return (
        <ul className={cn('flex flex-col gap-3.5', className)}>
            {items.map((item) => (
                <li
                    key={item.title}
                    className="flex items-start gap-2.5 text-[15px] leading-normal text-muted-foreground"
                >
                    <span className="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                        <Check aria-hidden className="size-3" strokeWidth={3} />
                    </span>
                    <span>
                        <b className="font-semibold text-foreground">
                            {item.title}
                        </b>{' '}
                        {item.text}
                    </span>
                </li>
            ))}
        </ul>
    );
}
