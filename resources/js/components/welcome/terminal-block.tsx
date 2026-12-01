import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export interface ITerminalBlockProps {
    children: ReactNode;
    className?: string;
}

/** A dark terminal with commands and their output. */
export function TerminalBlock({ children, className }: ITerminalBlockProps) {
    return (
        <pre
            className={cn(
                'overflow-x-auto rounded-xl bg-sidebar px-5 py-4 font-mono text-[13px] leading-7 whitespace-pre text-sidebar-strong',
                className,
            )}
        >
            {children}
        </pre>
    );
}

/** A line the person typed, after a dim `$`. */
export function TerminalCommand({ children }: { children: ReactNode }) {
    return (
        <span className="block">
            <span className="text-sidebar-muted select-none">$ </span>
            {children}
        </span>
    );
}

/** A line the program printed. */
export function TerminalOutput({ children }: { children: ReactNode }) {
    return <span className="block text-sidebar-muted">{children}</span>;
}
