import { RoutineFormFooter } from '@/components/routines/routine-form-footer';
import { RoutineJobFields } from '@/components/routines/routine-job-fields';
import { RoutineReachFields } from '@/components/routines/routine-reach-fields';
import { RoutineTemplatePicker } from '@/components/routines/routine-template-picker';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { useRoutineForm } from '@/hooks/use-routine-form';
import { startingAgentPublicId } from '@/lib/routines';
import type { IRoutineFormOptions } from '@/lib/routines';

type TRoutineData = App.Actions.Routine.Data.RoutineData;

export interface IRoutineFormProps {
    /** The routine to change, or null to make one. */
    routine: TRoutineData | null;
    options: IRoutineFormOptions;
    /** What a new routine starts with: an agent, a template, or neither. */
    starter: { agentPublicId: string | null; templateKey: string | null };
    onClose(): void;
}

/** Mounted while the sheet is open, so it starts from the routine as it is. */
export function RoutineForm({
    routine,
    options,
    starter,
    onClose,
}: IRoutineFormProps) {
    const template =
        options.templates.find((each) => each.key === starter.templateKey) ??
        null;
    const state = useRoutineForm(
        routine,
        {
            agentPublicId: startingAgentPublicId(
                options.agents,
                starter.agentPublicId,
            ),
            template,
            emailAvailable: options.emailAvailable,
            ownEmail: options.ownEmail,
        },
        onClose,
    );
    const { form, errors, applyTemplate, submit } = state;

    return (
        <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
            <div className="grid flex-1 content-start gap-5 overflow-y-auto px-4 pb-6">
                {errors.routine ? (
                    <Alert variant="destructive">
                        <AlertDescription>{errors.routine}</AlertDescription>
                    </Alert>
                ) : null}
                {routine === null && options.templates.length > 0 ? (
                    <RoutineTemplatePicker
                        templates={options.templates}
                        initialKey={template?.key ?? null}
                        onPick={applyTemplate}
                        hasScope={form.data.container_public_id !== null}
                    />
                ) : null}
                <RoutineJobFields
                    state={state}
                    agents={options.agents}
                    routine={routine}
                />
                <RoutineReachFields
                    state={state}
                    options={options}
                    routine={routine}
                />
            </div>
            <RoutineFormFooter
                submitLabel={routine ? 'Save routine' : 'Create routine'}
                processing={form.processing}
                canSubmit={form.data.agent_public_id !== ''}
                onCancel={onClose}
            />
        </form>
    );
}
