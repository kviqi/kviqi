import { Form, Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import type {
    TContainerData,
    TStatusData,
} from '@/components/containers/types';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { StatusRing } from '@/components/status-sets/status-ring';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { AGENT_KIND_LABELS } from '@/lib/agent-kinds';
import { canManageStack } from '@/lib/can-manage-stack';
import { update } from '@/routes/containers/agent-lanes';
import type { Auth } from '@/types';

type TAgentLaneRuleData = App.Actions.AgentLane.Data.AgentLaneRuleData;

interface IContainerAgentsPageProps {
    container: TContainerData;
    lane_rules: TAgentLaneRuleData[];
}

/** The select value for "no lane". */
const NONE = '__none';

/**
 * How each agent works this container's board: the lane it listens on, and
 * the lanes it moves a task into when it starts, waits for an answer, is
 * done or asks for changes.
 */
export default function ContainerAgentsSettings({
    container,
    lane_rules: laneRules,
}: IContainerAgentsPageProps) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const canManage = canManageStack(auth.user);

    return (
        <>
            <Head title={`${container.name} agents`} />
            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Agents"
                    description="How each agent works this board. An agent starts when you assign it, or when a task moves into the lane it listens on. Every lane is optional."
                />
                {canManage ? null : (
                    <p className="text-sm text-muted-foreground">
                        Only workspace admins can change these.
                    </p>
                )}
                {laneRules.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-6 text-sm text-muted-foreground">
                        This workspace has no agents yet.
                    </p>
                ) : (
                    laneRules.map((rule) => (
                        <AgentLaneForm
                            key={`${rule.agent_public_id}:${container.status_set.key}`}
                            container={container}
                            rule={rule}
                            disabled={!canManage}
                        />
                    ))
                )}
            </div>
        </>
    );
}

interface IAgentLaneFormProps {
    container: TContainerData;
    rule: TAgentLaneRuleData;
    disabled: boolean;
}

/** One agent's lanes in this container, saved on their own. */
function AgentLaneForm({ container, rule, disabled }: IAgentLaneFormProps) {
    const isReviewer = rule.agent_kind === 'code_review';
    const isCoder = rule.agent_kind === 'coding';
    const statuses = container.status_set.statuses;
    const [listenKey, setListenKey] = useState(rule.listen_status_key ?? NONE);
    const [onlyWhenAssigned, setOnlyWhenAssigned] = useState(
        rule.only_when_assigned,
    );
    const checkboxId = `agent-lanes-${rule.agent_public_id}-assigned`;
    const moves = [
        {
            name: 'start_status_key',
            label: 'When it starts, move to',
            value: rule.start_status_key,
        },
        ...(isCoder
            ? [
                  {
                      name: 'waiting_status_key',
                      label: 'While it waits for an answer, move to',
                      value: rule.waiting_status_key,
                      hint: 'When it asks a question in the comments, the task waits here until the person who started it replies.',
                  },
              ]
            : []),
        {
            name: 'done_status_key',
            label: isReviewer
                ? 'When it approves, move to'
                : "When it's done, move to",
            value: rule.done_status_key,
        },
        ...(isReviewer
            ? [
                  {
                      name: 'changes_status_key',
                      label: 'When it asks for changes, move to',
                      value: rule.changes_status_key,
                  },
              ]
            : []),
    ] as const;

    return (
        <Form
            {...update.form([container.public_id, rule.agent_public_id])}
            disableWhileProcessing
            options={{ preserveScroll: true }}
            onSuccess={() => toast.success(`${rule.agent_name}'s lanes saved`)}
            className="space-y-4 rounded-lg border p-4"
        >
            {({ processing, errors }) => (
                <fieldset disabled={disabled} className="space-y-4">
                    <div className="flex flex-wrap items-center gap-2">
                        <h3 className="font-medium">
                            {rule.agent_avatar_emoji
                                ? `${rule.agent_avatar_emoji} `
                                : null}
                            {rule.agent_name}
                        </h3>
                        <Badge variant="secondary">
                            {AGENT_KIND_LABELS[rule.agent_kind]}
                        </Badge>
                        {rule.is_default ? (
                            <Badge variant="outline">Default</Badge>
                        ) : null}
                    </div>

                    <input
                        type="hidden"
                        name="only_when_assigned"
                        value={onlyWhenAssigned ? '1' : '0'}
                    />

                    <div className="grid items-start gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <LaneSelect
                                name="listen_status_key"
                                label="Listens on"
                                none="No lane"
                                statuses={statuses}
                                value={listenKey}
                                onChange={setListenKey}
                                error={errors.listen_status_key}
                            />
                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id={checkboxId}
                                    checked={onlyWhenAssigned}
                                    onCheckedChange={(checked) =>
                                        setOnlyWhenAssigned(checked === true)
                                    }
                                    disabled={listenKey === NONE}
                                />
                                <Label
                                    htmlFor={checkboxId}
                                    className="font-normal"
                                >
                                    Only on tasks it's assigned to
                                </Label>
                            </div>
                        </div>
                        {moves.map((move) => (
                            <div key={move.name} className="grid gap-2">
                                <MoveLaneSelect
                                    name={move.name}
                                    label={move.label}
                                    hint={
                                        'hint' in move ? move.hint : undefined
                                    }
                                    statuses={statuses}
                                    defaultValue={move.value}
                                    error={errors[move.name]}
                                />
                            </div>
                        ))}
                    </div>

                    {disabled ? null : (
                        <Button type="submit" disabled={processing}>
                            {processing ? <Spinner /> : null}
                            Save {rule.agent_name}'s lanes
                        </Button>
                    )}
                </fieldset>
            )}
        </Form>
    );
}

interface IMoveLaneSelectProps {
    name: string;
    label: string;
    hint?: string;
    statuses: TStatusData[];
    defaultValue: string | null;
    error?: string;
}

/** A lane the agent moves a task into, which keeps its own choice. */
function MoveLaneSelect({ defaultValue, ...props }: IMoveLaneSelectProps) {
    const [value, setValue] = useState(defaultValue ?? NONE);

    return (
        <LaneSelect
            {...props}
            none="Leave it where it is"
            value={value}
            onChange={setValue}
        />
    );
}

interface ILaneSelectProps {
    name: string;
    label: string;
    /** A line under the picker on what the lane is for. */
    hint?: string;
    none: string;
    statuses: TStatusData[];
    value: string;
    onChange: (value: string) => void;
    error?: string;
}

/** A lane picker, sent with the form as its key, or empty for none. */
function LaneSelect({
    name,
    label,
    hint,
    none,
    statuses,
    value,
    onChange,
    error,
}: ILaneSelectProps) {
    return (
        <>
            <Label>{label}</Label>
            <input
                type="hidden"
                name={name}
                value={value === NONE ? '' : value}
            />
            <Select value={value} onValueChange={onChange}>
                <SelectTrigger className="w-full" aria-label={label}>
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value={NONE}>{none}</SelectItem>
                    {statuses.map((status) => (
                        <SelectItem key={status.key} value={status.key}>
                            <StatusRing
                                type={status.type}
                                color={status.color}
                                className="size-4"
                            />
                            {status.name}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            {hint ? (
                <span className="text-[12.5px] text-muted-foreground">
                    {hint}
                </span>
            ) : null}
            <InputError message={error} />
        </>
    );
}
