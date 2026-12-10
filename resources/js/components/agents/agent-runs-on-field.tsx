import { Laptop } from 'lucide-react';
import InputError from '@/components/input-error';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { isRunnableAgentTool, runtimeToolLabel } from '@/lib/agent-tools';

type TAgentRuntimeData = App.Actions.AgentRuntime.Data.AgentRuntimeData;
type TAgentKind = App.Enums.AgentKind;

export interface IAgentRunsOnFieldProps {
    runtimes: TAgentRuntimeData[];
    /** The agent's kind: a runtime that can't run it is offered but disabled. */
    kind: TAgentKind;
    /** `runtime public id|tool`, or empty while none is picked. */
    value: string;
    onChange(value: string): void;
    error?: string;
}

/** Why `tool` on `runtime` can't run an agent of `kind`, or null when it can. */
function unavailableReason(
    runtime: TAgentRuntimeData,
    tool: string,
    kind: TAgentKind,
): string | null {
    if (!isRunnableAgentTool(tool)) {
        return 'coming soon';
    }

    if (runtime.agent_kinds !== null && !runtime.agent_kinds.includes(kind)) {
        return 'not for this kind';
    }

    return runtime.unavailable_tools.includes(tool)
        ? 'own machines only'
        : null;
}

/** Picks the machine an agent runs on and the tool on it. */
export function AgentRunsOnField({
    runtimes,
    kind,
    value,
    onChange,
    error,
}: IAgentRunsOnFieldProps) {
    return (
        <div className="grid gap-1.5">
            <label
                htmlFor="agent-machine"
                className="text-[13px] leading-none font-semibold"
            >
                Runs on
            </label>
            <Select value={value} onValueChange={onChange}>
                <SelectTrigger
                    id="agent-machine"
                    aria-describedby="agent-machine-hint"
                    className="h-11 w-full rounded-lg text-[14.5px] sm:h-[38px]"
                >
                    <Laptop className="text-muted-foreground" aria-hidden />
                    <span className="min-w-0 flex-1 truncate text-left">
                        <SelectValue placeholder="Pick a machine and tool" />
                    </span>
                </SelectTrigger>
                <SelectContent>
                    {runtimes.flatMap((runtime) =>
                        runtime.tools.map((runtimeTool) => {
                            const optionValue = `${runtime.public_id}|${runtimeTool.id}`;
                            const reason = unavailableReason(
                                runtime,
                                runtimeTool.id,
                                kind,
                            );

                            return (
                                <SelectItem
                                    key={optionValue}
                                    value={optionValue}
                                    disabled={reason !== null}
                                >
                                    {runtime.name}{' '}
                                    <span className="text-muted-foreground">
                                        {runtime.is_shared ? '(shared) ' : ''}·{' '}
                                        {runtimeToolLabel(runtimeTool)}
                                        {reason === null ? '' : ` (${reason})`}
                                    </span>
                                </SelectItem>
                            );
                        }),
                    )}
                </SelectContent>
            </Select>
            <span
                id="agent-machine-hint"
                className="text-[12.5px] text-muted-foreground"
            >
                {runtimes.some((runtime) => runtime.is_shared)
                    ? 'A machine from Runtimes, and the tool on it. An agent on a shared machine is shared with everyone in the stack'
                    : 'A machine you paired in Runtimes, and the tool on it'}
            </span>
            <InputError message={error} />
        </div>
    );
}
