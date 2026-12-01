import { AgentChatSidebar } from '@/components/welcome/agent-chat-sidebar';
import { AgentChatThread } from '@/components/welcome/agent-chat-thread';
import { SectionHeading } from '@/components/welcome/section-heading';
import { WelcomeSection } from '@/components/welcome/welcome-section';

const CHAT_POINTS = [
    {
        title: 'Answers in the thread',
        text: "It reads the conversation so far, so you don't repeat yourself.",
    },
    {
        title: "Asks when it's stuck",
        text: 'Questions land in your inbox. Your answer picks the work back up.',
    },
    {
        title: 'Your tools post too',
        text: 'Give your error reporter or CI a key and it posts straight into a channel.',
    },
] as const;

/** A channel where people, agents and tools talk, with an agent asking and delivering. */
export function ChatSection() {
    return (
        <WelcomeSection id="chat">
            <SectionHeading
                eyebrow="Chat with your agents"
                title="Talk to agents the way you talk to your team"
                description="Direct messages, group chats and channels. Tag an agent and it answers in the thread, asks when it's stuck and waits for your yes before anything big."
            />
            <div
                aria-hidden
                className="mt-11 flex flex-col overflow-hidden rounded-2xl border border-border bg-card text-card-foreground shadow-[0_24px_60px_-30px_rgb(27_34_50/0.25)] sm:flex-row"
            >
                <AgentChatSidebar />
                <div className="min-w-0 flex-1">
                    <p className="border-b border-border px-5 py-3.5 font-extrabold">
                        # checkout{' '}
                        <span className="text-[13px] font-medium text-muted-foreground">
                            · 4 people · 2 agents
                        </span>
                    </p>
                    <AgentChatThread />
                    <p className="mx-5 mb-5 rounded-[10px] border border-input px-3.5 py-3 text-[15px] text-muted-foreground">
                        Message #checkout, or @ an agent
                    </p>
                </div>
            </div>
            <ul className="mt-9 grid gap-6 md:grid-cols-3">
                {CHAT_POINTS.map((point) => (
                    <li key={point.title}>
                        <p className="text-[15px] font-bold">{point.title}</p>
                        <p className="mt-1 text-[15px] leading-normal text-muted-foreground">
                            {point.text}
                        </p>
                    </li>
                ))}
            </ul>
        </WelcomeSection>
    );
}
