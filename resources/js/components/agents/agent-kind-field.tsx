import InputError from '@/components/input-error';
import { SegmentedControl } from '@/components/segmented-control';
import { AGENT_KIND_LABELS } from '@/lib/agent-kinds';

type TAgentKind = App.Enums.AgentKind;

const KIND_OPTIONS = Object.entries(AGENT_KIND_LABELS).map(
    ([value, label]) => ({ value: value as TAgentKind, label }),
);

export interface IAgentKindFieldProps {
    value: TAgentKind;
    onChange(kind: TAgentKind): void;
    error?: string;
}

/** The agent's kind as side-by-side choices; sent as a hidden field. */
export function AgentKindField({
    value,
    onChange,
    error,
}: IAgentKindFieldProps) {
    return (
        <div className="grid gap-1.5">
            <input type="hidden" name="kind" value={value} />
            <span
                id="agent-kind-label"
                className="text-[13px] leading-none font-semibold"
            >
                Kind
            </span>
            <SegmentedControl<TAgentKind>
                value={value}
                options={KIND_OPTIONS}
                onChange={onChange}
                aria-labelledby="agent-kind-label"
                className="grid w-full grid-cols-3 sm:flex sm:w-max"
            />
            <InputError message={error} />
        </div>
    );
}
