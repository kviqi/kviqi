import { RoutineActionsField } from '@/components/routines/routine-actions-field';
import { RoutineDeliveryField } from '@/components/routines/routine-delivery-field';
import { RoutineRecipientsField } from '@/components/routines/routine-recipients-field';
import { RoutineScopeField } from '@/components/routines/routine-scope-field';
import type { IUseRoutineFormReturn } from '@/hooks/use-routine-form';
import type { IRoutineFormOptions } from '@/lib/routines';

export interface IRoutineReachFieldsProps {
    state: IUseRoutineFormReturn;
    options: IRoutineFormOptions;
    /** The routine being changed, or null for a new one. */
    routine: App.Actions.Routine.Data.RoutineData | null;
}

/** What the routine reaches: its scope, what it may do, who it may email, and where its answer goes. */
export function RoutineReachFields({
    state,
    options,
    routine,
}: IRoutineReachFieldsProps) {
    const { form, errors, texts, setText, setScope } = state;
    const { data } = form;
    const agentName =
        options.agents.find((agent) => agent.public_id === data.agent_public_id)
            ?.name ??
        routine?.agent.name ??
        null;

    return (
        <>
            <RoutineScopeField
                containers={options.containers}
                value={data.container_public_id}
                onChange={setScope}
                error={errors.container_public_id}
            />
            <RoutineActionsField
                value={data.permissions}
                onChange={(value) => form.setData('permissions', value)}
                hasScope={data.container_public_id !== null}
                emailAvailable={options.emailAvailable}
                errors={errors}
            />
            {data.permissions.email !== 'off' ? (
                <RoutineRecipientsField
                    value={texts.recipients}
                    onChange={(text) => setText('recipients', text)}
                    isDoIt={data.permissions.email === 'do_it'}
                    errors={errors}
                />
            ) : null}
            <RoutineDeliveryField
                value={data.delivery}
                onChange={(value) => form.setData('delivery', value)}
                conversations={options.conversations}
                agentName={agentName}
                task={{
                    initialTitle:
                        routine?.delivery.kind === 'task'
                            ? routine.delivery_target_name
                            : null,
                    scopePublicId: data.container_public_id,
                }}
                email={{
                    isAvailable: options.emailAvailable,
                    addresses: texts.addresses,
                    onAddressesChange: (text) => setText('addresses', text),
                }}
                errors={errors}
            />
        </>
    );
}
