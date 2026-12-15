import { useForm } from '@inertiajs/react';
import type { InertiaFormProps } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import {
    newRoutineForm,
    routineForm,
    routineFormTexts,
    routinePayload,
    withoutScopedActions,
    withRoutineTemplate,
} from '@/lib/routines';
import type { IRoutineFormTexts, TRoutineForm } from '@/lib/routines';
import {
    store as storeRoutine,
    update as updateRoutine,
} from '@/routes/routines';

type TRoutineData = App.Actions.Routine.Data.RoutineData;
type TRoutineTemplateData = App.Actions.Routine.Data.RoutineTemplateData;

export interface IRoutineFormStart {
    /** The agent a new routine starts with. */
    agentPublicId: string;
    /** A template a new routine starts from. */
    template: TRoutineTemplateData | null;
    /** Whether kviqi can send email, so email templates fall back cleanly when it can't. */
    emailAvailable: boolean;
    /** Your own address, which delivering by email starts with. */
    ownEmail: string | null;
}

export interface IUseRoutineFormReturn {
    form: InertiaFormProps<TRoutineForm>;
    /** The form's errors, keyed by field path such as `schedule.time`. */
    errors: Record<string, string | undefined>;
    /** The list fields as typed, split when the form is sent. */
    texts: IRoutineFormTexts;
    setText(field: keyof IRoutineFormTexts, text: string): void;
    /** Sets the scope; clearing it turns off what needs one. */
    setScope(containerPublicId: string | null): void;
    /** Fills the name, instructions, skills and schedule from a template. */
    applyTemplate(template: TRoutineTemplateData): void;
    submit(event: FormEvent): void;
}

/** The new or edit routine form: its data, errors, and sending it. */
export function useRoutineForm(
    routine: TRoutineData | null,
    start: IRoutineFormStart,
    onSaved: () => void,
): IUseRoutineFormReturn {
    const [initial] = useState(() => {
        if (routine) {
            return routineForm(routine);
        }

        const blank = newRoutineForm(start.agentPublicId);

        return start.template
            ? withRoutineTemplate(blank, start.template, start.emailAvailable)
            : blank;
    });
    const form = useForm<TRoutineForm>(initial);
    const [texts, setTexts] = useState(() =>
        routineFormTexts(initial, start.ownEmail),
    );

    const setText = (field: keyof IRoutineFormTexts, text: string): void =>
        setTexts((current) => ({ ...current, [field]: text }));

    const setScope = (containerPublicId: string | null): void =>
        form.setData((current) => ({
            ...current,
            container_public_id: containerPublicId,
            permissions:
                containerPublicId === null
                    ? withoutScopedActions(current.permissions)
                    : current.permissions,
        }));

    const applyTemplate = (template: TRoutineTemplateData): void => {
        form.setData((current) =>
            withRoutineTemplate(current, template, start.emailAvailable),
        );
        setTexts((current) => ({
            ...current,
            skills: template.skill_names.join(', '),
            addresses:
                template.delivery_kind === 'email' &&
                current.addresses.trim() === '' &&
                start.ownEmail
                    ? start.ownEmail
                    : current.addresses,
        }));
    };

    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.transform((current) => routinePayload(current, texts));
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(routine ? 'Routine saved' : 'Routine created');
                onSaved();
            },
        };

        if (routine) {
            // Its page stays, so keep the form props it has already loaded.
            form.put(updateRoutine.url(routine.public_id), {
                ...options,
                only: ['routine', 'history'],
            });
        } else {
            form.post(storeRoutine.url(), options);
        }
    };

    return {
        form,
        errors: form.errors as Record<string, string | undefined>,
        texts,
        setText,
        setScope,
        applyTemplate,
        submit,
    };
}
