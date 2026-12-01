import { DialogFormField } from '@/components/dialog-form-field';
import { Input } from '@/components/ui/input';
import { firstError } from '@/lib/routines';

export interface IRoutineSkillsFieldProps {
    /** The names as typed, separated by commas. */
    value: string;
    onChange(value: string): void;
    /** The form's errors, keyed like `skill_names.0`. */
    errors: Record<string, string | undefined>;
}

/** The skills a routine should use, by name, from those its agent already gets. */
export function RoutineSkillsField({
    value,
    onChange,
    errors,
}: IRoutineSkillsFieldProps) {
    const error = firstError(errors, 'skill_names');

    return (
        <DialogFormField
            label="Skills"
            htmlFor="routine-skills"
            hint="Optional. Skills its agent already gets, by name, separated by commas."
            error={error}
        >
            <Input
                id="routine-skills"
                value={value}
                onChange={(event) => onChange(event.target.value)}
                placeholder="project-status-report"
                autoComplete="off"
                spellCheck={false}
                className="font-mono"
            />
        </DialogFormField>
    );
}
