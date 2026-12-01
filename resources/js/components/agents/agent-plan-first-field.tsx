import { useId } from 'react';
import InputError from '@/components/input-error';
import { SwitchTrack } from '@/components/ui/switch-track';

export interface IAgentPlanFirstFieldProps {
    checked: boolean;
    onChange(checked: boolean): void;
    error?: string;
}

/** Whether a coding agent posts a plan before it codes; sent as a hidden 1 or 0. */
export function AgentPlanFirstField({
    checked,
    onChange,
    error,
}: IAgentPlanFirstFieldProps) {
    const hintId = useId();

    return (
        <div className="grid gap-1">
            <input
                type="hidden"
                name="plan_first"
                value={checked ? '1' : '0'}
            />
            <button
                type="button"
                role="switch"
                aria-checked={checked}
                aria-describedby={hintId}
                onClick={() => onChange(!checked)}
                className="flex min-h-11 items-center gap-3 self-start rounded-[7px] text-left text-sm font-semibold focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:min-h-8"
            >
                <SwitchTrack checked={checked} />
                Plan first
            </button>
            <span id={hintId} className="text-[12.5px] text-muted-foreground">
                When assigned, it reads the code and posts a plan first. It
                starts coding only when you press Start work.
            </span>
            <InputError message={error} />
        </div>
    );
}
