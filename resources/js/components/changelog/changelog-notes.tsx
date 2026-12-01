import type { ReactNode } from 'react';
import ReactMarkdown from 'react-markdown';
import remarkGfm from 'remark-gfm';
import { cn } from '@/lib/utils';

/** The tint of a section's label, by its name: New, Improved, Fixed, and the rest in gray. */
const SECTION_TONES: Record<string, string> = {
    new: 'bg-primary/10 text-primary',
    improved:
        'bg-violet-50 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300',
    changed:
        'bg-violet-50 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300',
    fixed: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
    security:
        'bg-amber-50 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
};

function textOf(children: ReactNode): string {
    if (typeof children === 'string' || typeof children === 'number') {
        return String(children);
    }

    return Array.isArray(children) ? children.map(textOf).join('') : '';
}

const components = {
    h3: ({ children }: { children?: ReactNode }) => (
        <h3
            className={cn(
                'mt-6 inline-block rounded-md px-2.5 py-0.5 text-[12.5px] font-bold first:mt-0',
                SECTION_TONES[textOf(children).trim().toLowerCase()] ??
                    'bg-muted text-muted-foreground',
            )}
        >
            {children}
        </h3>
    ),
    p: ({ children }: { children?: ReactNode }) => (
        <p className="mt-3 text-base leading-relaxed text-foreground/80 first:mt-0">
            {children}
        </p>
    ),
    ul: ({ children }: { children?: ReactNode }) => (
        <ul className="mt-3 flex list-disc flex-col gap-2 pl-[18px] text-[15px] leading-relaxed text-foreground/80 marker:text-muted-foreground">
            {children}
        </ul>
    ),
    strong: ({ children }: { children?: ReactNode }) => (
        <strong className="font-semibold text-foreground">{children}</strong>
    ),
    a: ({ children, href }: { children?: ReactNode; href?: string }) => (
        <a
            href={href}
            className="font-medium text-primary underline-offset-4 hover:underline"
        >
            {children}
        </a>
    ),
    code: ({ children }: { children?: ReactNode }) => (
        <code className="rounded bg-muted px-1 py-0.5 font-mono text-[0.9em]">
            {children}
        </code>
    ),
};

/**
 * One release's notes from CHANGELOG.md: its summary, then each `###` section
 * (New, Improved, Fixed) as a tinted label over its list. Raw HTML in the
 * file is shown as text, never rendered.
 */
export function ChangelogNotes({ body }: { body: string }) {
    return (
        <div className="flex flex-col items-start">
            <ReactMarkdown remarkPlugins={[remarkGfm]} components={components}>
                {body}
            </ReactMarkdown>
        </div>
    );
}
