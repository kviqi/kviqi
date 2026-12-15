import { Link } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    API_DOCS_URL,
    GITHUB_URL,
    LICENSE_NAME,
    LICENSE_URL,
} from '@/components/welcome/constants';
import { OpenSourceRepoCard } from '@/components/welcome/open-source-repo-card';
import { index as docsIndex } from '@/routes/docs';

const OPEN_SOURCE_POINTS = [
    {
        title: 'Use it anywhere,',
        text: 'at home or at work, for any number of people.',
    },
    {
        title: 'Host it yourself',
        text: 'on a laptop, a homelab or any server that runs Laravel.',
    },
    {
        title: 'Change anything',
        text: 'and send it back as a pull request.',
    },
    {
        title: 'Inspect every line',
        text: 'with no black boxes, telemetry or vendor lock-in.',
    },
] as const;

/** Free to use, the code on GitHub, the benefits of open source, and the API. */
export function OpenSection() {
    return (
        <section
            id="open"
            className="scroll-mt-16 bg-sidebar py-20 text-sidebar-foreground sm:py-24"
        >
            <div className="mx-auto grid max-w-6xl items-start gap-14 px-4 sm:px-8 lg:grid-cols-2">
                <div>
                    <p className="text-[13px] font-bold tracking-wide text-sidebar-muted">
                        Open source
                    </p>
                    <h2 className="mt-2.5 text-3xl font-extrabold tracking-tight text-balance text-sidebar-strong sm:text-4xl">
                        Free to use. Every line on GitHub.
                    </h2>
                    <p className="mt-4 text-lg leading-relaxed text-pretty">
                        kviqi is built in the open. Read the code, host it
                        yourself, change it and use it at work as much as you
                        like. There are no plans, tiers or seat limits.
                    </p>
                    <ul className="mt-7 flex flex-col gap-3">
                        {OPEN_SOURCE_POINTS.map((point) => (
                            <li
                                key={point.title}
                                className="flex items-start gap-2.5"
                            >
                                <Check
                                    aria-hidden
                                    className="mt-0.5 size-5 shrink-0 text-emerald-400"
                                    strokeWidth={2.5}
                                />
                                <span>
                                    <b className="text-sidebar-strong">
                                        {point.title}
                                    </b>{' '}
                                    {point.text}
                                </span>
                            </li>
                        ))}
                    </ul>
                    <p className="mt-6 text-sm leading-relaxed text-sidebar-muted">
                        Licensed under the{' '}
                        <a
                            href={LICENSE_URL}
                            className="underline decoration-sidebar-border underline-offset-4 transition-colors hover:text-sidebar-strong hover:decoration-sidebar-strong focus-visible:rounded-xs focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none"
                        >
                            Functional Source License ({LICENSE_NAME})
                        </a>
                        . Every release becomes plain MIT two years after it's
                        out.
                    </p>
                </div>
                <div className="flex min-w-0 flex-col gap-3.5">
                    <OpenSourceRepoCard />
                    <div className="flex flex-wrap gap-2.5">
                        <Button
                            asChild
                            size="lg"
                            className="h-12 bg-sidebar-strong px-5 text-sidebar hover:bg-sidebar-strong/90"
                        >
                            <a href={GITHUB_URL}>View on GitHub</a>
                        </Button>
                        <Button
                            asChild
                            variant="outline"
                            size="lg"
                            className="h-12 border-sidebar-border bg-transparent px-5 text-sidebar-strong hover:bg-sidebar-hover hover:text-sidebar-strong"
                        >
                            <Link href={docsIndex()}>Read the docs</Link>
                        </Button>
                        <Button
                            asChild
                            variant="outline"
                            size="lg"
                            className="h-12 border-sidebar-border bg-transparent px-5 text-sidebar-strong hover:bg-sidebar-hover hover:text-sidebar-strong"
                        >
                            <a href={API_DOCS_URL}>API docs</a>
                        </Button>
                    </div>
                </div>
            </div>
        </section>
    );
}
