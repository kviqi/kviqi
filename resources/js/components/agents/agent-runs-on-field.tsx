import { Laptop, Server } from 'lucide-react';
import InputError from '@/components/input-error';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectLabel,
    SelectSeparator,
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

/** A server for a shared machine, a laptop for your own or none picked yet. */
function MachineIcon({
    runtime,
    className,
}: {
    runtime: TAgentRuntimeData | null;
    className: string;
}) {
    const Icon = runtime?.is_shared ? Server : Laptop;

    return <Icon className={className} aria-hidden />;
}

/** Your own machines first, then shared ones; online before offline within each. */
function byOwnThenOnline(a: TAgentRuntimeData, b: TAgentRuntimeData): number {
    return (
        Number(a.is_shared) - Number(b.is_shared) ||
        Number(b.is_online) - Number(a.is_online)
    );
}

/** The tool and machine a value names, as the closed field shows them. */
function selectedLabel(
    runtimes: TAgentRuntimeData[],
    value: string,
): { tool: string; runtime: TAgentRuntimeData } | null {
    const [runtimeId, toolId] = value.split('|');
    const runtime = runtimes.find(
        (candidate) => candidate.public_id === runtimeId,
    );
    const tool = runtime?.tools.find((candidate) => candidate.id === toolId);

    return runtime && tool ? { tool: runtimeToolLabel(tool), runtime } : null;
}

/** Picks the machine an agent runs on and the tool on it, grouped by machine. */
export function AgentRunsOnField({
    runtimes,
    kind,
    value,
    onChange,
    error,
}: IAgentRunsOnFieldProps) {
    const machines = runtimes
        .filter((runtime) => runtime.tools.length > 0)
        .sort(byOwnThenOnline);
    const selected = selectedLabel(runtimes, value);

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
                    <MachineIcon
                        runtime={selected?.runtime ?? null}
                        className="text-muted-foreground"
                    />
                    <span className="min-w-0 flex-1 truncate text-left">
                        <SelectValue placeholder="Pick a machine and tool">
                            {selected === null ? undefined : (
                                <>
                                    {selected.tool}
                                    <span className="text-muted-foreground">
                                        {' '}
                                        on {selected.runtime.name}
                                    </span>
                                </>
                            )}
                        </SelectValue>
                    </span>
                </SelectTrigger>
                <SelectContent className="max-w-(--radix-select-trigger-width)">
                    {machines.map((runtime, index) => (
                        <SelectGroup key={runtime.public_id}>
                            {index > 0 ? <SelectSeparator /> : null}
                            <SelectLabel className="flex items-center gap-1.5 text-foreground">
                                <MachineIcon
                                    runtime={runtime}
                                    className="size-3.5 shrink-0 text-muted-foreground"
                                />
                                <span className="min-w-0 truncate font-medium">
                                    {runtime.name}
                                </span>
                                <span className="shrink-0 font-normal text-muted-foreground">
                                    {runtime.is_shared ? 'Shared' : 'Yours'}
                                    {runtime.is_online ? '' : ' · offline'}
                                </span>
                            </SelectLabel>
                            {runtime.tools.map((runtimeTool) => {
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
                                        className="pl-7"
                                    >
                                        {runtimeToolLabel(runtimeTool)}
                                        {reason === null ? null : (
                                            <span className="text-muted-foreground">
                                                {' '}
                                                ({reason})
                                            </span>
                                        )}
                                    </SelectItem>
                                );
                            })}
                        </SelectGroup>
                    ))}
                </SelectContent>
            </Select>
            <span
                id="agent-machine-hint"
                className="text-[12.5px] text-muted-foreground"
            >
                {runtimes.some((runtime) => runtime.is_shared)
                    ? 'A machine from Runtimes, and the tool on it. An agent on a shared machine is shared with everyone in the stack'
                    : 'A machine you paired in Runtimes, and the tool on it'}
                . Rename machines in Runtimes
            </span>
            <InputError message={error} />
        </div>
    );
}
