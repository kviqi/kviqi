import { Link, usePage } from '@inertiajs/react';
import { ArrowRight, BookOpen } from 'lucide-react';
import { API_DOCS_URL, GITHUB_URL } from '@/components/welcome/constants';
import { PublicHead } from '@/components/welcome/public-head';
import type { IPublicPageSeo } from '@/components/welcome/public-head';
import { WelcomeFooter } from '@/components/welcome/welcome-footer';
import { WelcomeHeader } from '@/components/welcome/welcome-header';
import { show as showDoc } from '@/routes/docs';
import type { Auth } from '@/types';

type TDocSummary = App.Actions.Docs.Data.DocPageSummaryData;

export interface IDocsIndexPageProps {
    docs: TDocSummary[];
    seo: IPublicPageSeo;
}

/** Public guides overview, linking into every feature guide plus the API docs. */
export default function DocsIndex({ docs, seo }: IDocsIndexPageProps) {
    const { auth } = usePage<{ auth: Auth }>().props;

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

                <main>
                    <section className="mx-auto max-w-6xl px-4 pt-12 pb-8 sm:px-8 sm:pt-[72px] sm:pb-12">
                        <span className="inline-flex items-center gap-2 rounded-full bg-primary/10 py-1 pr-3 pl-2.5 text-[12.5px] font-bold text-primary">
                            <BookOpen className="size-3.5" aria-hidden />
                            Documentation
                        </span>
                        <h1 className="mt-4 text-[34px] leading-[1.06] font-extrabold tracking-tight sm:text-[52px]">
                            kviqi guides &amp; docs
                        </h1>
                        <p className="mt-3 max-w-2xl text-base leading-relaxed text-muted-foreground sm:mt-4 sm:text-lg">
                            Everything you need to run AI coding agents on
                            tasks, connect kviqi via MCP, manage project files,
                            schedule routines, or self-host your own instance.
                        </p>
                    </section>

                    <section
                        aria-label="Feature guides"
                        className="mx-auto max-w-6xl px-4 pb-24 sm:px-8"
                    >
                        <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {docs.map((doc) => (
                                <li key={doc.slug}>
                                    <Link
                                        href={showDoc(doc.slug)}
                                        className="group flex h-full flex-col justify-between rounded-[12px] border border-border bg-card p-5 transition-colors hover:border-primary/40 hover:bg-muted/40 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                    >
                                        <div>
                                            <h2 className="text-lg font-bold tracking-tight text-foreground group-hover:text-primary">
                                                {doc.title}
                                            </h2>
                                            <p className="mt-2 text-[14.5px] leading-relaxed text-muted-foreground">
                                                {doc.summary}
                                            </p>
                                        </div>
                                        <span className="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-primary">
                                            Read guide
                                            <ArrowRight
                                                className="size-4 transition-transform group-hover:translate-x-0.5"
                                                aria-hidden
                                            />
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>

                        <div className="mt-10 flex flex-wrap items-center gap-x-6 gap-y-2 border-t border-border pt-6 text-sm text-muted-foreground">
                            <span>Looking for the HTTP API or source?</span>
                            <a
                                href={API_DOCS_URL}
                                className="font-semibold text-primary underline-offset-4 hover:underline"
                            >
                                REST API reference
                            </a>
                            <a
                                href={GITHUB_URL}
                                className="font-semibold text-primary underline-offset-4 hover:underline"
                            >
                                Source code on GitHub
                            </a>
                        </div>
                    </section>
                </main>

                <WelcomeFooter />
            </div>
        </>
    );
}
