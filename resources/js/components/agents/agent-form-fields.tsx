import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { AgentActiveField } from '@/components/agents/agent-active-field';
import { AgentKindField } from '@/components/agents/agent-kind-field';
import { AgentPictureField } from '@/components/agents/agent-picture-field';
import { AgentPlanFirstField } from '@/components/agents/agent-plan-first-field';
import { AgentPresetPicker } from '@/components/agents/agent-preset-picker';
import { AgentRunsOnField } from '@/components/agents/agent-runs-on-field';
import { DialogFormField } from '@/components/dialog-form-field';
import { DialogFormFooter } from '@/components/dialog-form-footer';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type { TAgentData } from '@/lib/agent-kinds';
import { store as storeAgent, update as updateAgent } from '@/routes/agents';

type TAgentKind = App.Enums.AgentKind;
type TAgentRuntimeData = App.Actions.AgentRuntime.Data.AgentRuntimeData;

export interface IAgentFormFieldsProps {
    agent: TAgentData | null;
    runtimes: TAgentRuntimeData[];
    presets: App.Actions.PersonalityPreset.Data.PersonalityPresetsData;
    onClose(): void;
}

/** Creates or edits an agent: picture and name, kind, machine, instructions and model. */
export function AgentFormFields({
    agent,
    runtimes,
    presets,
    onClose,
}: IAgentFormFieldsProps) {
    const [machineAndTool, setMachineAndTool] = useState(
        agent?.runtime_public_id && agent.tool
            ? `${agent.runtime_public_id}|${agent.tool}`
            : '',
    );
    const [runtimePublicId = '', tool = ''] = machineAndTool.split('|');
    // A shared agent can only move to another shared machine.
    const machines = agent?.is_shared
        ? runtimes.filter((runtime) => runtime.is_shared)
        : runtimes;
    const [kind, setKind] = useState<TAgentKind>(agent?.kind ?? 'coding');
    const [active, setActive] = useState(agent?.active ?? true);
    const [planFirst, setPlanFirst] = useState(agent?.plan_first ?? false);
    const runtime = runtimes.find(
        (candidate) => candidate.public_id === runtimePublicId,
    );
    // As the server decides it: a coding agent, except on Cursor Cloud.
    const canPlanFirst = kind === 'coding' && runtime?.kind !== 'cursor_cloud';
    const onApiMachine = runtime?.kind === 'api';
    // Greptile picks its own model.
    const onGreptile = runtime?.kind === 'greptile';
    const [avatarEmoji, setAvatarEmoji] = useState<string | null>(
        agent?.avatar_emoji ?? null,
    );
    const [instructions, setInstructions] = useState(agent?.instructions ?? '');

    return (
        <Form
            {...(agent ? updateAgent.form(agent.public_id) : storeAgent.form())}
            disableWhileProcessing
            options={{ preserveScroll: true }}
            onSuccess={() => {
                toast.success(agent ? 'Agent updated' : 'Agent created');
                onClose();
            }}
            className="grid gap-3.5"
        >
            {({ processing, errors }) => (
                <>
                    <input
                        type="hidden"
                        name="runtime_public_id"
                        value={runtimePublicId}
                    />
                    <input type="hidden" name="tool" value={tool} />
                    <input
                        type="hidden"
                        name="avatar_emoji"
                        value={avatarEmoji ?? ''}
                    />

                    <div className="flex items-start gap-2.5">
                        <AgentPictureField
                            value={avatarEmoji}
                            onChange={setAvatarEmoji}
                        />
                        <div className="flex-1">
                            <DialogFormField
                                label="Name"
                                htmlFor="agent-name"
                                error={errors.name ?? errors.avatar_emoji}
                            >
                                <Input
                                    id="agent-name"
                                    name="name"
                                    defaultValue={agent?.name ?? ''}
                                    required
                                    autoFocus
                                />
                            </DialogFormField>
                        </div>
                    </div>

                    <AgentKindField
                        value={kind}
                        onChange={setKind}
                        error={errors.kind}
                    />

                    <AgentRunsOnField
                        runtimes={machines}
                        kind={kind}
                        value={machineAndTool}
                        onChange={setMachineAndTool}
                        error={errors.runtime_public_id ?? errors.tool}
                    />

                    <DialogFormField
                        label="Instructions"
                        htmlFor="agent-instructions"
                        hint="How it talks and behaves. Start from a preset, or write your own."
                        error={errors.instructions}
                    >
                        <div className="-mt-1 flex justify-end">
                            <AgentPresetPicker
                                presets={presets}
                                onPick={setInstructions}
                            />
                        </div>
                        <Textarea
                            id="agent-instructions"
                            name="instructions"
                            rows={4}
                            value={instructions}
                            onChange={(event) =>
                                setInstructions(event.target.value)
                            }
                            className="resize-none rounded-lg leading-normal"
                        />
                    </DialogFormField>

                    {onGreptile ? null : (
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
                                placeholder={
                                    runtime?.default_model ?? 'Default'
                                }
                                defaultValue={agent?.model ?? ''}
                            />
                        </DialogFormField>
                    )}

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

                    {canPlanFirst ? (
                        <AgentPlanFirstField
                            checked={planFirst}
                            onChange={setPlanFirst}
                            error={errors.plan_first}
                        />
                    ) : null}

                    {agent ? (
                        <AgentActiveField
                            checked={active}
                            onChange={setActive}
                            error={errors.active}
                        />
                    ) : null}

                    <DialogFormFooter
                        submitLabel={agent ? 'Save changes' : 'Create agent'}
                        processing={processing}
                        canSubmit={machineAndTool !== ''}
                        onCancel={onClose}
                    />
                </>
            )}
        </Form>
    );
}
