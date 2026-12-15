import { useState } from 'react';
import { DialogFormField } from '@/components/dialog-form-field';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { routineTemplateOutputLabel } from '@/lib/routines';

type TRoutineTemplateData = App.Actions.Routine.Data.RoutineTemplateData;

export interface IRoutineTemplatePickerProps {
    templates: TRoutineTemplateData[];
    /** The template the sheet opened with, if any. */
    initialKey: string | null;
    onPick(template: TRoutineTemplateData): void;
    /** Whether a scope is picked, which some templates need. */
    hasScope: boolean;
}

/** "Start from a template": fills the name, instructions, skills and schedule. */
export function RoutineTemplatePicker({
    templates,
    initialKey,
    onPick,
    hasScope,
}: IRoutineTemplatePickerProps) {
    const [pickedKey, setPickedKey] = useState(initialKey);
    const picked = templates.find((template) => template.key === pickedKey);

    return (
        <DialogFormField
            label="Start from a template"
            htmlFor="routine-template"
            hint="Optional. It fills in the name, instructions, skills, schedule, permissions and delivery, which you can change."
        >
            <Select
                value={pickedKey ?? ''}
                onValueChange={(key) => {
                    const template = templates.find((each) => each.key === key);

                    if (template) {
                        setPickedKey(key);
                        onPick(template);
                    }
                }}
            >
                <SelectTrigger
                    id="routine-template"
                    className="h-11 w-full rounded-lg text-[14.5px] sm:h-[38px]"
                >
                    <SelectValue placeholder="Pick a template" />
                </SelectTrigger>
                <SelectContent>
                    {templates.map((template) => (
                        <SelectItem key={template.key} value={template.key}>
                            {template.name}
                            <span className="text-muted-foreground">
                                {template.schedule_description} ·{' '}
                                {routineTemplateOutputLabel(template)}
                            </span>
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            {picked ? (
                <span className="text-[12.5px] text-muted-foreground">
                    {picked.description}
                    {!hasScope ? ' Pick its project as the scope below.' : ''}
                </span>
            ) : null}
        </DialogFormField>
    );
}
