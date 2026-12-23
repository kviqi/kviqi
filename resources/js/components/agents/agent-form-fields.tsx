import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { AgentActiveField } from '@/components/agents/agent-active-field';
import { AgentInstructionsField } from '@/components/agents/agent-instructions-field';
import { AgentKindField } from '@/components/agents/agent-kind-field';
import { AgentModelFields } from '@/components/agents/agent-model-fields';
import { AgentNameField } from '@/components/agents/agent-name-field';
import { AgentPlanFirstField } from '@/components/agents/agent-plan-first-field';
import { AgentRunsOnField } from '@/components/agents/agent-runs-on-field';
import { DialogFormFooter } from '@/components/dialog-form-footer';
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

/**
 * Creates or edits an agent: its settings, and beside them its instructions.
 * On phones the instructions go under the settings.
 */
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
            className="grid gap-5"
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

                    <div className="grid gap-5 md:grid-cols-[340px_minmax(0,1fr)] md:gap-8">
                        <div className="grid content-start gap-4">
                            <AgentNameField
                                defaultName={agent?.name ?? ''}
                                avatarEmoji={avatarEmoji}
                                onAvatarEmojiChange={setAvatarEmoji}
                                error={errors.name ?? errors.avatar_emoji}
                            />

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

                            <AgentModelFields
                                agent={agent}
                                runtime={runtime}
                                errors={errors}
                            />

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
                        </div>

                        <AgentInstructionsField
                            value={instructions}
                            presets={presets}
                            onChange={setInstructions}
                            error={errors.instructions}
                        />
                    </div>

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
