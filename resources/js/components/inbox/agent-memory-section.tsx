export interface IAgentMemorySectionProps {
    /** "What it remembers", or "What your agent remembers" among others. */
    title: string;
    /** "chat", "channel" or "conversation". */
    place: string;
}

/** What the agent remembers of a conversation when it answers. */
export function AgentMemorySection({ title, place }: IAgentMemorySectionProps) {
    return (
        <section className="space-y-1">
            <h3 className="text-[13px] font-semibold text-foreground/80">
                {title}
            </h3>
            <p className="leading-relaxed text-foreground/80">
                The latest 50 messages in this {place}. It can read older ones
                when it needs them.
            </p>
        </section>
    );
}
