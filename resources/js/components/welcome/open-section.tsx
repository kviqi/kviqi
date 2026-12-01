import { Check, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    API_DOCS_URL,
    GITHUB_URL,
    LICENSE_NAME,
} from '@/components/welcome/constants';
import { OpenSourceRepoCard } from '@/components/welcome/open-source-repo-card';
import { cn } from '@/lib/utils';

const LICENSE_POINTS = [
    {
        isAllowed: true,
        title: 'Use it anywhere,',
        text: 'at home or at work, for any number of people.',
    },
    {
        isAllowed: true,
        title: 'Host it yourself',
        text: 'on a laptop, a homelab or any server that runs Laravel.',
    },
    {
        isAllowed: true,
        title: 'Change anything',
        text: 'and send it back as a pull request.',
    },
    {
        isAllowed: false,
        title: "Just don't sell it",
        text: 'or run it as a paid service that competes with kviqi.',
    },
] as const;

/** A tick for what the licence allows, a cross for what it doesn't. */
function PointIcon({ isAllowed }: { isAllowed: boolean }) {
    const Icon = isAllowed ? Check : X;

    return (
        <Icon
            aria-label={isAllowed ? 'Allowed' : 'Not allowed'}
            className={cn(
                'mt-0.5 size-5 shrink-0',
                isAllowed ? 'text-emerald-400' : 'text-amber-400',
            )}
            strokeWidth={2.5}
        />
    );
}

/** Free to use, the code on GitHub, what the licence allows, and the API. */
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
                        {LICENSE_POINTS.map((point) => (
                            <li
                                key={point.title}
                                className="flex items-start gap-2.5"
                            >
                                <PointIcon isAllowed={point.isAllowed} />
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
                        Licensed under the Functional Source License,{' '}
                        {LICENSE_NAME}. Every release becomes plain MIT two
                        years after it's out.
                    </p>
                </div>
                <div className="flex min-w-0 flex-col gap-3.5">
                    <OpenSourceRepoCard />
                    <div className="flex flex-col gap-2.5 sm:flex-row">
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
                            <a href={API_DOCS_URL}>Read the API docs</a>
                        </Button>
                    </div>
                </div>
            </div>
        </section>
    );
}
