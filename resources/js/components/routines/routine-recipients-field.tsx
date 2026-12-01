import { DialogFormField } from '@/components/dialog-form-field';
import { RoutineAddressInput } from '@/components/routines/routine-address-input';
import { RoutineEmailsAnyoneWarning } from '@/components/routines/routine-emails-anyone-warning';
import { firstError, parseTextList } from '@/lib/routines';

export interface IRoutineRecipientsFieldProps {
    /** Addresses and `@domain`s as typed, separated by commas. */
    value: string;
    onChange(value: string): void;
    /** Email is on Do it, so with none listed it emails without asking. */
    isDoIt: boolean;
    /** The form's errors, keyed like `allowed_recipients.0`. */
    errors: Record<string, string | undefined>;
}

/** Who the routine may email: addresses or whole domains. Empty means anyone. */
export function RoutineRecipientsField({
    value,
    onChange,
    isDoIt,
    errors,
}: IRoutineRecipientsFieldProps) {
    const isEmpty = parseTextList(value).length === 0;

    return (
        <DialogFormField
            label="Allowed recipients"
            htmlFor="routine-recipients"
            hint="Optional. Addresses or whole domains, such as anna@supplier.dk or @supplier.dk. Leave empty to allow anyone."
            error={firstError(errors, 'allowed_recipients')}
        >
            <RoutineAddressInput
                id="routine-recipients"
                value={value}
                onChange={onChange}
                placeholder="@supplier.dk, anna@example.com"
            />
            {isDoIt && isEmpty ? (
                <RoutineEmailsAnyoneWarning advice="Add the addresses or domains it should write to, or use Ask first." />
            ) : null}
        </DialogFormField>
    );
}
