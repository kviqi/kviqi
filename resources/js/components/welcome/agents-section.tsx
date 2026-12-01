import { CheckList } from '@/components/welcome/check-list';
import { SectionHeading } from '@/components/welcome/section-heading';
import { WelcomeSection } from '@/components/welcome/welcome-section';

const AGENT_WAYS = [
    {
        emoji: '📌',
        title: 'Assign it a task',
        description:
            'Pick an agent in the assignee list and it starts. Its answer lands as a comment, with a todo for you to check it.',
    },
    {
        emoji: '💬',
        title: 'Tag it in a comment',
        description:
            'Write @Researcher in any thread. It reads the task and the conversation so far, then answers right there.',
    },
    {
        emoji: '✉️',
        title: 'Chat with it',
        description:
            'A chat with your agent that remembers what you said. Turn the good parts into tasks with one click.',
    },
] as const;

const IN_CHARGE_POINTS = [
    {
        title: 'Approvals.',
        text: "New subtasks, status changes and anything high-impact wait for your yes. The server checks it, so an agent can't sneak past.",
    },
    {
        title: 'Questions.',
        text: 'Stuck agents ask you in the inbox. Your reply picks the work back up.',
    },
    {
        title: 'Follow-ups.',
        text: '"Check this again in a week" wakes the agent then. Nothing sits running in between.',
    },
    {
        title: 'Costs.',
        text: 'See what each task and each agent has cost so far.',
    },
] as const;

/** The three ways to work with an agent, and how you keep control. */
export function AgentsSection() {
    return (
        <WelcomeSection id="agents">
            <SectionHeading
                eyebrow="Agents are teammates"
                title="Work with agents the way you work with people"
                description="No separate AI tab and no prompt box to babysit. Agents sit in the same tasks, comments and chats as everyone else."
            />
            <ul className="mt-11 grid gap-5 md:grid-cols-3">
                {AGENT_WAYS.map((way) => (
                    <li
                        key={way.title}
                        className="rounded-2xl border border-border bg-card p-6"
                    >
                        <span
                            aria-hidden
                            className="flex size-9 items-center justify-center rounded-lg bg-muted text-lg"
                        >
                            {way.emoji}
                        </span>
                        <h3 className="mt-3.5 text-[17px] font-bold">
                            {way.title}
                        </h3>
                        <p className="mt-1.5 text-[15px] leading-normal text-muted-foreground">
                            {way.description}
                        </p>
                    </li>
                ))}
            </ul>
            <div className="mt-14 grid items-start gap-6 md:grid-cols-2 md:gap-12">
                <div>
                    <h3 className="text-[22px] font-extrabold tracking-tight">
                        You stay in charge
                    </h3>
                    <p className="mt-2 text-[15px] text-muted-foreground">
                        Agents can be eager. kviqi keeps them on a short leash.
                    </p>
                </div>
                <CheckList items={IN_CHARGE_POINTS} />
            </div>
        </WelcomeSection>
    );
}
