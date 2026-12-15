import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ReactMarkdown from 'react-markdown';
import remarkGfm from 'remark-gfm';
import { GITHUB_URL } from '@/components/welcome/constants';
import { show as showDoc } from '@/routes/docs';

function textOf(children: ReactNode): string {
    if (typeof children === 'string' || typeof children === 'number') {
        return String(children);
    }

    if (Array.isArray(children)) {
        return children.map(textOf).join('');
    }

    if (
        children !== null &&
        typeof children === 'object' &&
        'props' in children &&
        children.props !== null &&
        typeof children.props === 'object' &&
        'children' in children.props
    ) {
        return textOf((children.props as { children?: ReactNode }).children);
    }

    return '';
}

/** GitHub-style heading anchor slug so in-doc `#section` links land cleanly. */
function headingSlug(text: string): string {
    return text
        .toLowerCase()
        .trim()
        .replace(/[^\w\s-]/g, '')
        .replace(/\s+/g, '-');
}

function resolveDocHref(href: string): {
    url: string;
    internal: boolean;
    external: boolean;
} {
    if (href.startsWith('#')) {
        return { url: href, internal: false, external: false };
    }

    if (/^https?:\/\//i.test(href)) {
        return { url: href, internal: false, external: true };
    }

    const siblingDoc = /^([a-z0-9-]+)\.md(#.*)?$/i.exec(href);

    if (siblingDoc !== null) {
        const [, slug, hash = ''] = siblingDoc;

        return {
            url: `${showDoc.url(slug)}${hash}`,
            internal: true,
            external: false,
        };
    }

    if (href.startsWith('../../')) {
        const repoPath = href.replace(/^(?:\.\.\/)+/, '');

        return {
            url: `${GITHUB_URL}/blob/main/${repoPath}`,
            internal: false,
            external: true,
        };
    }

    return { url: href, internal: false, external: false };
}

const components = {
    h2: ({ children }: { children?: ReactNode }) => (
        <h2
            id={headingSlug(textOf(children))}
            className="mt-10 scroll-mt-24 border-b border-border pb-2 text-2xl font-extrabold tracking-tight text-foreground first:mt-0"
        >
            {children}
        </h2>
    ),
    h3: ({ children }: { children?: ReactNode }) => (
        <h3
            id={headingSlug(textOf(children))}
            className="mt-7 scroll-mt-24 text-lg font-bold tracking-tight text-foreground"
        >
            {children}
        </h3>
    ),
    h4: ({ children }: { children?: ReactNode }) => (
        <h4
            id={headingSlug(textOf(children))}
            className="mt-5 scroll-mt-24 text-base font-semibold text-foreground"
        >
            {children}
        </h4>
    ),
    p: ({ children }: { children?: ReactNode }) => (
        <p className="mt-4 text-[15.5px] leading-relaxed text-foreground/85 first:mt-0">
            {children}
        </p>
    ),
    ul: ({ children }: { children?: ReactNode }) => (
        <ul className="mt-4 flex list-disc flex-col gap-2 pl-5 text-[15.5px] leading-relaxed text-foreground/85 marker:text-muted-foreground">
            {children}
        </ul>
    ),
    ol: ({ children }: { children?: ReactNode }) => (
        <ol className="mt-4 flex list-decimal flex-col gap-2 pl-5 text-[15.5px] leading-relaxed text-foreground/85 marker:text-muted-foreground">
            {children}
        </ol>
    ),
    li: ({ children }: { children?: ReactNode }) => (
        <li className="pl-0.5">{children}</li>
    ),
    strong: ({ children }: { children?: ReactNode }) => (
        <strong className="font-semibold text-foreground">{children}</strong>
    ),
    blockquote: ({ children }: { children?: ReactNode }) => (
        <blockquote className="mt-4 border-l-2 border-primary/40 pl-4 text-[15px] text-muted-foreground">
            {children}
        </blockquote>
    ),
    hr: () => <hr className="my-8 border-border" />,
    a: ({ children, href }: { children?: ReactNode; href?: string }) => {
        if (!href) {
            return <>{children}</>;
        }

        const resolved = resolveDocHref(href);
        const className =
            'font-medium text-primary underline decoration-primary/35 underline-offset-4 transition-colors hover:decoration-primary';

        if (resolved.internal) {
            return (
                <Link href={resolved.url} className={className}>
                    {children}
                </Link>
            );
        }

        if (resolved.external) {
            return (
                <a
                    href={resolved.url}
                    target="_blank"
                    rel="noopener noreferrer"
                    className={className}
                >
                    {children}
                </a>
            );
        }

        return (
            <a href={resolved.url} className={className}>
                {children}
            </a>
        );
    },
    code: ({
        children,
        className,
    }: {
        children?: ReactNode;
        className?: string;
    }) =>
        className ? (
            <code className="font-mono text-[13.5px] leading-relaxed">
                {children}
            </code>
        ) : (
            <code className="rounded bg-muted px-1.5 py-0.5 font-mono text-[0.88em] text-foreground">
                {children}
            </code>
        ),
    pre: ({ children }: { children?: ReactNode }) => (
        <pre className="mt-4 overflow-x-auto rounded-[10px] border border-border bg-muted/70 p-4 font-mono text-[13.5px] leading-relaxed text-foreground">
            {children}
        </pre>
    ),
    table: ({ children }: { children?: ReactNode }) => (
        <div className="mt-5 overflow-x-auto rounded-[10px] border border-border">
            <table className="w-full border-collapse text-left text-sm">
                {children}
            </table>
        </div>
    ),
    thead: ({ children }: { children?: ReactNode }) => (
        <thead className="border-b border-border bg-muted/60 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
            {children}
        </thead>
    ),
    tbody: ({ children }: { children?: ReactNode }) => (
        <tbody className="divide-y divide-border">{children}</tbody>
    ),
    tr: ({ children }: { children?: ReactNode }) => <tr>{children}</tr>,
    th: ({ children }: { children?: ReactNode }) => (
        <th className="px-3.5 py-2.5 font-semibold">{children}</th>
    ),
    td: ({ children }: { children?: ReactNode }) => (
        <td className="px-3.5 py-2.5 align-top leading-relaxed text-foreground/85">
            {children}
        </td>
    ),
};

/**
 * Renders one guide from `docs/features/*.md`. Raw HTML in Markdown is shown as
 * text, never executed, and relative `.md` links navigate to `/docs/<slug>`.
 */
export function DocMarkdown({ body }: { body: string }) {
    return (
        <div className="min-w-0">
            <ReactMarkdown remarkPlugins={[remarkGfm]} components={components}>
                {body}
            </ReactMarkdown>
        </div>
    );
}
