import { PreviewCard, PreviewMessage } from '@/components/welcome/hero-preview';

/** A made-up "Ask anything" chat: a question about the project, answered from its tasks, files and notes. */
export function ProjectAskPreview() {
    return (
        <PreviewCard
            title="Ask anything"
            subtitle="· Website relaunch · only you see this"
            className="min-w-0"
        >
            <div className="flex flex-col gap-4 p-4">
                <PreviewMessage author={{ name: 'Ida Lund' }} time="11:20">
                    <p>
                        Can we still launch on the 2nd? And what happens if we
                        slip?
                    </p>
                </PreviewMessage>
                <PreviewMessage
                    author={{ name: 'Researcher', avatar_emoji: '🔎' }}
                    tag="Agent"
                    time="11:20"
                >
                    <p>
                        Yes, if the checkout copy lands this week: 24 of 31
                        tasks are done and the two overdue ones only wait on
                        copy. If we slip, acme-contract.pdf gives a 5-day grace
                        period, then a 2% discount per week. Jonas pinned a code
                        freeze for the 28th.
                    </p>
                </PreviewMessage>
            </div>
        </PreviewCard>
    );
}
