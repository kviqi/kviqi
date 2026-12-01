import InputError from '@/components/input-error';
import { RoutineActionRow } from '@/components/routines/routine-action-row';
import { firstError, NO_MAILER_TEXT, ROUTINE_ACTIONS } from '@/lib/routines';

type TRoutinePermissionsData = App.Actions.Routine.Data.RoutinePermissionsData;

export interface IRoutineActionsFieldProps {
    value: TRoutinePermissionsData;
    onChange(value: TRoutinePermissionsData): void;
    /** Comment, Tasks, Statuses and Files act in the scope, so they need one. */
    hasScope: boolean;
    /** Whether kviqi can send email, which Email needs. */
    emailAvailable: boolean;
    /** The form's errors, keyed like `permissions.comment`. */
    errors: Record<string, string | undefined>;
}

/** Why an action can't be turned on, or null when it can. */
function disabledReason(
    action: App.Enums.RoutineAction,
    lacksScope: boolean,
    emailAvailable: boolean,
): string | null {
    if (lacksScope) {
        return 'Pick a scope first: it only acts there.';
    }

    return action === 'email' && !emailAvailable ? NO_MAILER_TEXT : null;
}

/** "May do": what a routine may change besides reading, each Off, Ask first or Do it. */
export function RoutineActionsField({
    value,
    onChange,
    hasScope,
    emailAvailable,
    errors,
}: IRoutineActionsFieldProps) {
    const error = firstError(errors, 'permissions');

    return (
        <fieldset className="grid gap-1">
            <legend className="text-[13px] font-semibold">May do</legend>
            <p className="text-[12.5px] text-muted-foreground">
                It can always read. Ask first sends you an approval card; Do it
                acts straight away.
            </p>
            <div className="mt-1">
                {ROUTINE_ACTIONS.map((option) => (
                    <RoutineActionRow
                        key={option.action}
                        option={option}
                        value={value[option.action]}
                        onChange={(permission) =>
                            onChange({ ...value, [option.action]: permission })
                        }
                        disabledReason={disabledReason(
                            option.action,
                            option.needsScope && !hasScope,
                            emailAvailable,
                        )}
                    />
                ))}
            </div>
            <InputError message={error} />
        </fieldset>
    );
}
