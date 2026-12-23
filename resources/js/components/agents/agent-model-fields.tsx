import { DialogFormField } from '@/components/dialog-form-field';
import { Input } from '@/components/ui/input';
import type { TAgentData } from '@/lib/agent-kinds';

export interface IAgentModelFieldsProps {
    agent: TAgentData | null;
    /** The machine it runs on, or undefined while none is picked. */
    runtime: App.Actions.AgentRuntime.Data.AgentRuntimeData | undefined;
    errors: { model?: string; run_cost_cap_usd?: string };
}

/** The agent's model, and on an API machine what a run may cost. */
export function AgentModelFields({
    agent,
    runtime,
    errors,
}: IAgentModelFieldsProps) {
    // Greptile picks its own model.
    if (runtime?.kind === 'greptile') {
        return null;
    }

    const onApiMachine = runtime?.kind === 'api';

    return (
        <>
            <DialogFormField
                label="Model"
                htmlFor="agent-model"
                hint={
                    onApiMachine
                        ? "A model of the machine's provider, such as claude-sonnet-5-5, or vendor/model on OpenRouter. Leave empty for the machine's default."
                        : "Leave empty for the tool's default. On Vertex AI, use a model your Google Cloud project has turned on."
                }
                error={errors.model}
            >
                <Input
                    id="agent-model"
                    name="model"
                    placeholder={runtime?.default_model ?? 'Default'}
                    defaultValue={agent?.model ?? ''}
                />
            </DialogFormField>

            {onApiMachine ? (
                <DialogFormField
                    label="Cost cap per run (USD)"
                    htmlFor="agent-run-cost-cap"
                    hint="A run stops once it has cost this much. Leave empty for $2."
                    error={errors.run_cost_cap_usd}
                >
                    <Input
                        id="agent-run-cost-cap"
                        name="run_cost_cap_usd"
                        type="number"
                        inputMode="decimal"
                        min="0.01"
                        step="0.01"
                        placeholder="2.00"
                        defaultValue={agent?.run_cost_cap_usd ?? ''}
                    />
                </DialogFormField>
            ) : null}
        </>
    );
}
