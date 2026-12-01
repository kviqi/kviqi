import { DialogFormField } from '@/components/dialog-form-field';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { UserAvatar } from '@/components/user-avatar';
import type { TAgentData } from '@/lib/agent-kinds';

export interface IRoutineAgentFieldProps {
    agents: TAgentData[];
    value: string;
    onChange(value: string): void;
    /** The routine's own agent when you may no longer run it, shown so the field isn't empty. */
    unavailableAgent?: App.Actions.Routine.Data.RoutineAgentData | null;
    error?: string;
}

/** Picks the agent that does a routine: your own, or one on a shared machine. */
export function RoutineAgentField({
    agents,
    value,
    onChange,
    unavailableAgent = null,
    error,
}: IRoutineAgentFieldProps) {
    const isUnavailable =
        unavailableAgent !== null && unavailableAgent.public_id === value;

    return (
        <DialogFormField
            label="Agent"
            htmlFor="routine-agent"
            hint={
                isUnavailable
                    ? `${unavailableAgent.name} is no longer available to you. Pick another agent to save.`
                    : "It runs on that agent's machine, which has to be on."
            }
            error={error}
        >
            <Select value={value} onValueChange={onChange}>
                <SelectTrigger
                    id="routine-agent"
                    className="h-11 w-full rounded-lg text-[14.5px] sm:h-[38px]"
                >
                    <SelectValue placeholder="Pick an agent" />
                </SelectTrigger>
                <SelectContent>
                    {unavailableAgent ? (
                        <SelectItem value={unavailableAgent.public_id} disabled>
                            <UserAvatar
                                user={unavailableAgent}
                                className="size-5 rounded-[5px] text-xs"
                            />
                            {unavailableAgent.name}
                            <span className="text-muted-foreground">
                                (no longer available)
                            </span>
                        </SelectItem>
                    ) : null}
                    {agents.map((agent) => (
                        <SelectItem
                            key={agent.public_id}
                            value={agent.public_id}
                        >
                            <UserAvatar
                                user={agent}
                                className="size-5 rounded-[5px] text-xs"
                            />
                            {agent.name}
                            {agent.is_shared ? (
                                <span className="text-muted-foreground">
                                    (shared)
                                </span>
                            ) : null}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </DialogFormField>
    );
}
