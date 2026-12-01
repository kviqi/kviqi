import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export interface IWelcomeSectionProps {
    id: string;
    /** Two columns side by side on wide screens, such as text and a picture. */
    isSplit?: boolean;
    className?: string;
    children: ReactNode;
}

/** One band of the front page, linked from the header by its `id`. */
export function WelcomeSection({
    id,
    isSplit = false,
    className,
    children,
}: IWelcomeSectionProps) {
    return (
        <section
            id={id}
            className={cn(
                'scroll-mt-16 border-t border-border py-20 sm:py-24',
                className,
            )}
        >
            <div
                className={cn(
                    'mx-auto max-w-6xl px-4 sm:px-8',
                    isSplit && 'grid items-center gap-14 lg:grid-cols-2',
                )}
            >
                {children}
            </div>
        </section>
    );
}

/** The small blue label above a heading. */
export function Eyebrow({ children }: { children: ReactNode }) {
    return (
        <p className="text-[13px] font-bold tracking-wide text-primary">
            {children}
        </p>
    );
}
