import type { ReactNode } from 'react';
import ReactMarkdown from 'react-markdown';
import type {
    ExtraProps,
    Options as ReactMarkdownOptions,
} from 'react-markdown';
import rehypeRaw from 'rehype-raw';
import rehypeSanitize, { defaultSchema } from 'rehype-sanitize';
import remarkGfm from 'remark-gfm';
import {
    TaskDescriptionCheckbox,
    TaskDescriptionTaskItem,
} from '@/components/containers/task-description-task-item';
import { cn } from '@/lib/utils';

const descriptionSchema = {
    ...defaultSchema,
    tagNames: [...(defaultSchema.tagNames ?? []), 'u'],
};

const remarkPlugins = [remarkGfm];
const rehypePlugins: ReactMarkdownOptions['rehypePlugins'] = [
    rehypeRaw,
    [rehypeSanitize, descriptionSchema],
];

const descriptionComponents = {
    h1: ({ children }: { children?: ReactNode }) => (
        <h1 className="text-lg font-semibold tracking-tight text-foreground">
            {children}
        </h1>
    ),
    h2: ({ children }: { children?: ReactNode }) => (
        <h2 className="text-base font-semibold tracking-tight text-foreground">
            {children}
        </h2>
    ),
    h3: ({ children }: { children?: ReactNode }) => (
        <h3 className="text-sm font-semibold text-foreground">{children}</h3>
    ),
    p: ({ children }: { children?: ReactNode }) => (
        <p className="text-[13.5px] whitespace-pre-wrap text-foreground">
            {children}
        </p>
    ),
    ul: ({
        children,
        className,
    }: {
        children?: ReactNode;
        className?: string;
    }) => (
        <ul
            className={cn(
                'space-y-1 text-[13.5px]',
                className?.includes('contains-task-list')
                    ? 'list-none pl-0'
                    : 'list-disc pl-5',
            )}
        >
            {children}
        </ul>
    ),
    ol: ({ children }: { children?: ReactNode }) => (
        <ol className="list-decimal space-y-1 pl-5 text-[13.5px]">
            {children}
        </ol>
    ),
    li: ({
        children,
        className,
        node,
    }: {
        children?: ReactNode;
        className?: string;
    } & ExtraProps) =>
        className?.includes('task-list-item') ? (
            <TaskDescriptionTaskItem node={node}>
                {children}
            </TaskDescriptionTaskItem>
        ) : (
            <li className="text-foreground">{children}</li>
        ),
    input: ({ type, checked }: { type?: string; checked?: boolean }) =>
        type === 'checkbox' ? (
            <TaskDescriptionCheckbox checked={checked} />
        ) : null,
    a: ({ children, href }: { children?: ReactNode; href?: string }) => (
        <a
            href={href}
            className="font-medium text-primary underline underline-offset-2"
            target="_blank"
            rel="noreferrer noopener"
        >
            {children}
        </a>
    ),
    code: ({
        children,
        className,
    }: {
        children?: ReactNode;
        className?: string;
    }) =>
        className ? (
            <code className={cn(className, 'font-mono text-[12px]')}>
                {children}
            </code>
        ) : (
            <code className="rounded bg-muted px-1 py-0.5 font-mono text-[12px]">
                {children}
            </code>
        ),
    pre: ({ children }: { children?: ReactNode }) => (
        <pre className="overflow-x-auto rounded-md bg-muted p-3 font-mono text-[12px]">
            {children}
        </pre>
    ),
    blockquote: ({ children }: { children?: ReactNode }) => (
        <blockquote className="border-l-2 border-border pl-3 text-muted-foreground">
            {children}
        </blockquote>
    ),
};

export interface ITaskDescriptionViewProps {
    value: string;
    emptyText?: string;
    className?: string;
}

export function TaskDescriptionView({
    value,
    emptyText = 'No description yet.',
    className,
}: ITaskDescriptionViewProps) {
    const trimmedValue = value.trim();

    if (trimmedValue === '') {
        return (
            <p className={cn('text-[13.5px] text-muted-foreground', className)}>
                {emptyText}
            </p>
        );
    }

    return (
        <div
            className={cn(
                'task-description-view space-y-3 text-[13.5px] leading-relaxed text-foreground',
                className,
            )}
        >
            <ReactMarkdown
                remarkPlugins={remarkPlugins}
                rehypePlugins={rehypePlugins}
                components={descriptionComponents}
            >
                {trimmedValue}
            </ReactMarkdown>
        </div>
    );
}
