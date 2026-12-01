import { formatCost } from '@/lib/format-cost';

/** What an agent's cost means, wherever a cost is shown. */
export const COST_EXPLANATION =
    "What this would cost on the API. On a subscription plan it counts against your plan's limits instead.";

export interface ICostNoteProps {
    label: string;
    costUsd: number;
    suffix?: string;
}

export function CostNote({ label, costUsd, suffix }: ICostNoteProps) {
    return (
        <p className="text-xs text-muted-foreground" title={COST_EXPLANATION}>
            {label} about {formatCost(costUsd)}
            {suffix ? ` ${suffix}` : ''}
        </p>
    );
}
