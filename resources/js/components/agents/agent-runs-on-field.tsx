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
                            const isRunnable = isRunnableAgentTool(
                                runtimeTool.id,
                            );
                            const runsKind =
                                runtime.agent_kinds === null ||
                                runtime.agent_kinds.includes(kind);

                            return (
                                <SelectItem
                                    key={optionValue}
                                    value={optionValue}
                                    disabled={!isRunnable || !runsKind}
                                >
                                    {runtime.name}{' '}
                                    <span className="text-muted-foreground">
                                        {runtime.is_shared ? '(shared) ' : ''}·{' '}
                                        {runtimeToolLabel(runtimeTool)}
                                        {isRunnable ? '' : ' (coming soon)'}
                                        {isRunnable && !runsKind
                                            ? ' (not for this kind)'
                                            : ''}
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
