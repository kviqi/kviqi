import { PreviewCard } from '@/components/welcome/hero-preview';

const OVERVIEW_STATS = [
    { label: 'Done', value: '24' },
    { label: 'Overdue', value: '2' },
] as const;

/** A small note in the made-up overview: a grey label and a line of text. */
function OverviewNote({ label, text }: { label: string; text: string }) {
    return (
        <div className="rounded-lg border border-border px-3 py-2.5 text-sm leading-normal">
            <p className="text-xs font-bold text-muted-foreground">{label}</p>
            <p className="mt-1">{text}</p>
        </div>
    );
}

/** A made-up project overview: how it's going, the AI status brief and a file the AI has read. */
export function ProjectOverviewPreview() {
    return (
        <PreviewCard
            title="Website relaunch"
            subtitle="· Overview"
            className="min-w-0 border-primary/30 shadow-lg shadow-primary/10"
        >
            <div className="flex flex-col gap-3 p-4">
                <dl className="grid grid-cols-2 gap-2">
                    {OVERVIEW_STATS.map((stat) => (
                        <div
                            key={stat.label}
                            className="rounded-lg border border-border px-3 py-2"
                        >
                            <dt className="text-xs text-muted-foreground">
                                {stat.label}
                            </dt>
                            <dd className="text-xl font-extrabold">
                                {stat.value}
                            </dd>
                        </div>
                    ))}
                </dl>
                <OverviewNote
                    label="Status brief · written by AI"
                    text="On track for launch on the 2nd. Checkout is the one risk: two tasks wait on copy."
                />
                <OverviewNote
                    label="acme-contract.pdf"
                    text="Read by AI: a fixed-price contract, launch by 2 December, 30 days' notice."
                />
            </div>
        </PreviewCard>
    );
}
