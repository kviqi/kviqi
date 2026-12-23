import { AgentPresetPicker } from '@/components/agents/agent-preset-picker';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

export interface IAgentInstructionsFieldProps {
    value: string;
    presets: App.Actions.PersonalityPreset.Data.PersonalityPresetsData;
    onChange(instructions: string): void;
    error?: string;
}

/**
 * The agent's instructions, with "Start from a preset" beside the label. The
 * text box fills the height it is given.
 */
export function AgentInstructionsField({
    value,
    presets,
    onChange,
    error,
}: IAgentInstructionsFieldProps) {
    return (
        <div className="flex min-w-0 flex-col gap-1.5">
            <div className="flex h-3.5 items-center justify-between">
                <Label
                    htmlFor="agent-instructions"
                    className="text-[13px] font-semibold"
                >
                    Instructions
                </Label>
                <div className="-mr-3">
                    <AgentPresetPicker presets={presets} onPick={onChange} />
                </div>
            </div>
            <Textarea
                id="agent-instructions"
                name="instructions"
                value={value}
                onChange={(event) => onChange(event.target.value)}
                aria-describedby="agent-instructions-hint"
                className="min-h-40 flex-1 resize-none rounded-lg leading-normal md:min-h-[340px]"
            />
            <span
                id="agent-instructions-hint"
                className="text-[12.5px] text-muted-foreground"
            >
                How it talks and behaves.
            </span>
            <InputError message={error} />
        </div>
    );
}
