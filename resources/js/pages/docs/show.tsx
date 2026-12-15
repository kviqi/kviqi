import { Link, usePage } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, ChevronRight } from 'lucide-react';
import { DocMarkdown } from '@/components/docs/doc-markdown';
import { PublicHead } from '@/components/welcome/public-head';
import type { IPublicPageSeo } from '@/components/welcome/public-head';
import { WelcomeFooter } from '@/components/welcome/welcome-footer';
import { WelcomeHeader } from '@/components/welcome/welcome-header';
import { cn } from '@/lib/utils';
import { index as docsIndex, show as showDoc } from '@/routes/docs';
import type { Auth } from '@/types';

type TDocPage = App.Actions.Docs.Data.DocPageData;
type TDocSummary = App.Actions.Docs.Data.DocPageSummaryData;

export interface IDocShowPageProps {
    doc: TDocPage;
    docs: TDocSummary[];
    seo: IPublicPageSeo;
}

/** One public feature guide with sidebar navigation across all guides. */
export default function DocShow({ doc, docs, seo }: IDocShowPageProps) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const currentIndex = docs.findIndex((item) => item.slug === doc.slug);
    const previousDoc = currentIndex > 0 ? docs[currentIndex - 1] : null;
    const nextDoc =
        currentIndex >= 0 && currentIndex < docs.length - 1
            ? docs[currentIndex + 1]
            : null;

    return (
        <>
            <PublicHead seo={seo} />
            <div
                data-accent="blue"
                className="min-h-screen bg-background text-foreground"
            >
                <WelcomeHeader
                    isAuthenticated={Boolean(auth.user)}
                    page="docs"
                />

                <main className="mx-auto flex max-w-6xl flex-wrap items-start gap-x-12 gap-y-8 px-4 pt-10 pb-24 sm:px-8 sm:pt-14">
                    <nav
                        aria-label="Documentation guides"
                        className="flex w-full gap-2 overflow-x-auto pb-1 lg:sticky lg:top-24 lg:w-[230px] lg:flex-col lg:gap-0.5 lg:overflow-visible"
                    >
                        <p className="mb-2 hidden px-2.5 text-[13px] font-semibold text-muted-foreground lg:block">
                            Guides
                        </p>
                        {docs.map((item) => {
                            const active = item.slug === doc.slug;

                            return (
                                <Link
                                    key={item.slug}
                                    href={showDoc(item.slug)}
                                    aria-current={active ? 'page' : undefined}
                                    className={cn(
                                        'shrink-0 rounded-full px-3.5 py-2 text-sm font-medium transition-colors lg:rounded-[7px] lg:px-2.5 lg:py-2 lg:text-[14.5px]',
                                        active
                                            ? 'bg-foreground font-semibold text-background lg:bg-muted lg:text-foreground'
                                            : 'bg-muted text-foreground/80 hover:text-foreground lg:bg-transparent lg:hover:bg-muted',
                                    )}
                                >
                                    {item.title}
                                </Link>
                            );
                        })}
                    </nav>

                    <article className="min-w-0 flex-[999_1_560px]">
                        <nav
                            aria-label="Breadcrumb"
                            className="flex items-center gap-1.5 text-sm text-muted-foreground"
                        >
                            <Link
                                href={docsIndex()}
                                className="font-medium transition-colors hover:text-foreground"
                            >
                                Docs
                            </Link>
                            <ChevronRight className="size-3.5" aria-hidden />
                            <span className="truncate text-foreground">
                                {doc.title}
                            </span>
                        </nav>

                        <h1 className="mt-4 text-3xl leading-[1.1] font-extrabold tracking-tight sm:text-4xl">
                            {doc.title}
                        </h1>
                        <p className="mt-3 text-base leading-relaxed text-muted-foreground sm:text-lg">
                            {doc.summary}
                        </p>

                        <div className="mt-8 border-t border-border pt-8">
                            <DocMarkdown body={doc.body} />
                        </div>

                        {previousDoc || nextDoc ? (
                            <nav
                                aria-label="Adjacent guides"
                                className="mt-12 grid gap-3 border-t border-border pt-6 sm:grid-cols-2"
                            >
                                {previousDoc ? (
                                    <Link
                                        href={showDoc(previousDoc.slug)}
                                        className="flex flex-col gap-1 rounded-[10px] border border-border p-4 transition-colors hover:border-primary/40 hover:bg-muted/40"
                                    >
                                        <span className="inline-flex items-center gap-1 text-xs font-semibold text-muted-foreground">
                                            <ArrowLeft
                                                className="size-3.5"
                                                aria-hidden
                                            />
                                            Previous
                                        </span>
                                        <span className="font-semibold text-foreground">
                                            {previousDoc.title}
                                        </span>
                                    </Link>
                                ) : (
                                    <div />
                                )}
                                {nextDoc ? (
                                    <Link
                                        href={showDoc(nextDoc.slug)}
                                        className="flex flex-col items-end gap-1 rounded-[10px] border border-border p-4 text-right transition-colors hover:border-primary/40 hover:bg-muted/40"
                                    >
                                        <span className="inline-flex items-center gap-1 text-xs font-semibold text-muted-foreground">
                                            Next
                                            <ArrowRight
                                                className="size-3.5"
                                                aria-hidden
                                            />
                                        </span>
                                        <span className="font-semibold text-foreground">
                                            {nextDoc.title}
                                        </span>
                                    </Link>
                                ) : null}
                            </nav>
                        ) : null}
                    </article>
                </main>

                <WelcomeFooter />
            </div>
        </>
    );
}
