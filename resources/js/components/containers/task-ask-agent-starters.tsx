import { ArrowUpLeft } from 'lucide-react';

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

/** Ready questions, one per row, that fill the text box to send or edit. */
export function TaskAskAgentStarters({
    disabled = false,
    onPick,
}: ITaskAskAgentStartersProps) {
    return (
        <div
            role="group"
            aria-label="Starter questions"
            className="flex flex-col divide-y divide-border border-y border-border"
        >
            {STARTER_PROMPTS.map((prompt) => (
                <button
                    key={prompt}
                    type="button"
                    disabled={disabled}
                    onClick={() => onPick(prompt)}
                    className="group flex h-11 items-center justify-between text-left text-sm font-medium outline-none hover:bg-muted/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset disabled:opacity-50"
                >
                    {prompt}
                    <ArrowUpLeft
                        aria-hidden
                        className="size-3.5 text-muted-foreground group-hover:text-foreground"
                    />
                </button>
            ))}
        </div>
    );
}
