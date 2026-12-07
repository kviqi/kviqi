const STARTER_PROMPTS = [
    'Split into subtasks',
    'Which are blocked?',
    'Find duplicates',
    'Estimate points',
    'Sum up for standup',
] as const;

export interface ITaskAskAgentStartersProps {
    disabled?: boolean;
    onPick(prompt: string): void;
}

/** Ready questions that fill the text box, to send as they are or edit. */
export function TaskAskAgentStarters({
    disabled = false,
    onPick,
}: ITaskAskAgentStartersProps) {
    return (
        <div
            role="group"
            aria-label="Starter questions"
            className="flex flex-wrap gap-1.5"
        >
            {STARTER_PROMPTS.map((prompt) => (
                <button
                    key={prompt}
                    type="button"
                    disabled={disabled}
                    onClick={() => onPick(prompt)}
                    className="inline-flex h-7 items-center rounded-full border border-border bg-background px-2.5 text-[12.5px] font-medium text-foreground/80 transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50 pointer-coarse:h-9"
                >
                    {prompt}
                </button>
            ))}
        </div>
    );
}
