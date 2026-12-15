import { usePage } from '@inertiajs/react';
import { ChangelogNotes } from '@/components/changelog/changelog-notes';
import { PublicHead } from '@/components/welcome/public-head';
import type { IPublicPageSeo } from '@/components/welcome/public-head';
import { WelcomeFooter } from '@/components/welcome/welcome-footer';
import { WelcomeHeader } from '@/components/welcome/welcome-header';
import { cn } from '@/lib/utils';
import type { Auth } from '@/types';

type TChangelogEntryData = App.Actions.Changelog.Data.ChangelogEntryData;

export interface IChangelogPageProps {
    entries: TChangelogEntryData[];
    seo: IPublicPageSeo;
}

const longDate = new Intl.DateTimeFormat('en', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    timeZone: 'UTC',
});

const shortDate = new Intl.DateTimeFormat('en', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC',
});

function anchor(entry: TChangelogEntryData): string {
    return `v${entry.version}`;
}

/** What changed in each release, newest first, as a timeline, for anyone. */
export default function Changelog({ entries, seo }: IChangelogPageProps) {
    const { auth } = usePage<{ auth: Auth }>().props;

    return (
        <>
            <PublicHead seo={seo} />
            {/* Like the front page, it always wears kviqi's blue. */}
            <div
                data-accent="blue"
                className="min-h-screen bg-background text-foreground"
            >
                <WelcomeHeader
                    isAuthenticated={Boolean(auth.user)}
                    page="changelog"
                />

                <section className="mx-auto max-w-6xl px-4 pt-12 pb-8 sm:px-8 sm:pt-[72px] sm:pb-12">
                    <span className="inline-flex items-center gap-2 rounded-full bg-primary/10 py-1 pr-3 pl-2.5 text-[12.5px] font-bold text-primary">
                        <span
                            className="size-[7px] rounded-full bg-primary"
                            aria-hidden
                        />
                        Changelog
                    </span>
                    <h1 className="mt-4 text-[34px] leading-[1.06] font-extrabold tracking-tight sm:text-[52px]">
                        What&apos;s new in kviqi
                    </h1>
                    <p className="mt-3 max-w-xl text-base leading-relaxed text-muted-foreground sm:mt-4 sm:text-lg">
                        What changed in each release, newest first. The same
                        notes are on every release on GitHub.
                    </p>
                </section>

                {entries.length === 0 ? (
                    <p className="mx-auto max-w-6xl px-4 pb-24 text-muted-foreground sm:px-8">
                        No releases yet.
                    </p>
                ) : (
                    <div className="mx-auto flex max-w-6xl flex-wrap items-start gap-x-14 gap-y-6 px-4 pb-24 sm:px-8">
                        <nav
                            aria-label="Releases"
                            className="flex w-full gap-2 overflow-x-auto pb-1 lg:sticky lg:top-24 lg:w-[200px] lg:flex-col lg:gap-0.5 lg:overflow-visible lg:pt-1.5"
                        >
                            <p className="mb-3 hidden text-[13px] font-semibold text-muted-foreground lg:block">
                                Releases
                            </p>
                            {entries.map((entry, index) => (
                                <a
                                    key={entry.version}
                                    href={`#${anchor(entry)}`}
                                    className={cn(
                                        'flex shrink-0 items-center justify-between gap-3 rounded-full px-3.5 py-2.5 text-sm font-semibold transition-colors lg:rounded-[7px] lg:px-2.5 lg:py-2 lg:text-[14.5px]',
                                        index === 0
                                            ? 'bg-foreground text-background lg:bg-muted lg:text-foreground'
                                            : 'bg-muted text-foreground/80 hover:text-foreground lg:bg-transparent lg:font-normal lg:hover:bg-muted',
                                    )}
                                >
                                    <span>{entry.version}</span>
                                    <span className="hidden text-xs font-normal text-muted-foreground lg:inline">
                                        {shortDate.format(new Date(entry.date))}
                                    </span>
                                </a>
                            ))}
                        </nav>

                        <ol className="min-w-0 flex-[999_1_560px]">
                            {entries.map((entry, index) => {
                                const isLatest = index === 0;
                                const isLast = index === entries.length - 1;

                                return (
                                    <li
                                        key={entry.version}
                                        id={anchor(entry)}
                                        className="flex scroll-mt-24 gap-4 sm:gap-7"
                                    >
                                        <div
                                            className="flex shrink-0 flex-col items-center"
                                            aria-hidden
                                        >
                                            <span
                                                className={cn(
                                                    'mt-2.5 size-3 rounded-full sm:size-3.5',
                                                    isLatest
                                                        ? 'bg-primary ring-4 ring-primary/20 sm:ring-[5px]'
                                                        : 'border-2 border-border bg-background',
                                                )}
                                            />
                                            {isLast ? null : (
                                                <span className="mt-2.5 w-0.5 flex-1 bg-border" />
                                            )}
                                        </div>
                                        <article
                                            className={cn(
                                                'min-w-0 flex-1',
                                                isLast ? '' : 'pb-10 sm:pb-14',
                                            )}
                                        >
                                            <div className="flex flex-wrap items-baseline gap-x-3.5 gap-y-1.5">
                                                <h2 className="text-2xl font-extrabold tracking-tight sm:text-[28px]">
                                                    {entry.version}
                                                </h2>
                                                <time
                                                    dateTime={entry.date}
                                                    className="text-[13.5px] text-muted-foreground sm:text-sm"
                                                >
                                                    {longDate.format(
                                                        new Date(entry.date),
                                                    )}
                                                </time>
                                                {isLatest ? (
                                                    <span className="rounded-full bg-primary px-2.5 py-0.5 text-xs font-bold text-primary-foreground">
                                                        Latest
                                                    </span>
                                                ) : null}
                                            </div>
                                            <div className="mt-3">
                                                <ChangelogNotes
                                                    body={entry.body}
                                                />
                                            </div>
                                        </article>
                                    </li>
                                );
                            })}
                        </ol>
                    </div>
                )}

                <WelcomeFooter />
            </div>
        </>
    );
}
