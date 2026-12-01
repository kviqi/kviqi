import { PageCard } from '@/components/page-card';

export interface IAgentInstructionsCardProps {
    instructions: string | null;
    /** Set when you can change the agent. */
    onEdit?(): void;
}

/** "Instructions": what the agent is told on every run. */
export function AgentInstructionsCard({
    instructions,
    onEdit,
}: IAgentInstructionsCardProps) {
    const hasInstructions = instructions !== null && instructions.trim() !== '';

    return (
        <PageCard
            title="Instructions"
            aside={
                onEdit ? (
                    <button
                        type="button"
                        onClick={onEdit}
                        className="-my-3 flex min-h-11 items-center rounded-md px-1 text-[13px] font-semibold text-primary hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:my-0 md:min-h-0"
                    >
                        Edit
                        <span className="sr-only"> instructions</span>
                    </button>
                ) : null
            }
        >
            <p
                className={
                    hasInstructions
                        ? 'mt-2 text-sm leading-normal whitespace-pre-wrap text-foreground/85'
                        : 'mt-2 text-sm text-muted-foreground'
                }
            >
                {hasInstructions
                    ? instructions
                    : 'No instructions. It follows its kind and the task.'}
            </p>
        </PageCard>
    );
}
