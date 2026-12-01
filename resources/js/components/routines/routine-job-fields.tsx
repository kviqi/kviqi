import { DialogFormField } from '@/components/dialog-form-field';
import { RoutineAgentField } from '@/components/routines/routine-agent-field';
import { RoutineScheduleField } from '@/components/routines/routine-schedule-field';
import { RoutineSkillsField } from '@/components/routines/routine-skills-field';
import { RoutineTimezoneField } from '@/components/routines/routine-timezone-field';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type { IUseRoutineFormReturn } from '@/hooks/use-routine-form';
import type { TAgentData } from '@/lib/agent-kinds';
import { unavailableRoutineAgent } from '@/lib/routines';

export interface IRoutineJobFieldsProps {
    state: IUseRoutineFormReturn;
    agents: TAgentData[];
    /** The routine being changed, or null for a new one. */
    routine: App.Actions.Routine.Data.RoutineData | null;
}

/** The job itself: which agent does it, its name, when it runs, what to do and the skills to use. */
export function RoutineJobFields({
    state,
    agents,
    routine,
}: IRoutineJobFieldsProps) {
    const { form, errors, texts, setText } = state;
    const { data } = form;

    return (
        <>
            <RoutineAgentField
                agents={agents}
                value={data.agent_public_id}
                onChange={(value) => form.setData('agent_public_id', value)}
                unavailableAgent={unavailableRoutineAgent(routine, agents)}
                error={errors.agent_public_id}
            />
            <DialogFormField
                label="Name"
                htmlFor="routine-name"
                error={errors.name}
            >
                <Input
                    id="routine-name"
                    value={data.name}
                    onChange={(event) =>
                        form.setData('name', event.target.value)
                    }
                    placeholder="Weekly project status"
                    maxLength={120}
                    required
                />
            </DialogFormField>
            <RoutineScheduleField
                value={data.schedule}
                onChange={(value) => form.setData('schedule', value)}
                errors={errors}
            />
            <RoutineTimezoneField
                value={data.schedule.timezone}
                onChange={(timezone) =>
                    form.setData('schedule', { ...data.schedule, timezone })
                }
                error={errors['schedule.timezone']}
            />
            <DialogFormField
                label="Instructions"
                htmlFor="routine-instructions"
                hint="What to do each time, in plain words. Each run also gets the last answer."
                error={errors.instructions}
            >
                <Textarea
                    id="routine-instructions"
                    value={data.instructions}
                    onChange={(event) =>
                        form.setData('instructions', event.target.value)
                    }
                    placeholder="Write the status of this project: what got done, what's stuck, what's next."
                    rows={5}
                    className="rounded-lg leading-normal"
                />
            </DialogFormField>
            <RoutineSkillsField
                value={texts.skills}
                onChange={(text) => setText('skills', text)}
                errors={errors}
            />
        </>
    );
}
