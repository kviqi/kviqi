import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';

export interface ISharedRuntimeCheckboxProps {
    id: string;
    /** Whether you may add one the whole stack shares: without it, nothing is shown. */
    canShare: boolean;
    checked: boolean;
    onChange(checked: boolean): void;
    error?: string;
}

/**
 * A hosted runtime's `shared` field: a hidden input the form sends, and for
 * stack admins the checkbox that sets it.
 */
export function SharedRuntimeCheckbox({
    id,
    canShare,
    checked,
    onChange,
    error,
}: ISharedRuntimeCheckboxProps) {
    return (
        <>
            <input type="hidden" name="shared" value={checked ? '1' : '0'} />
            {canShare ? (
                <div className="flex items-center gap-2">
                    <Checkbox
                        id={id}
                        checked={checked}
                        onCheckedChange={(value) => onChange(value === true)}
                    />
                    <Label htmlFor={id} className="font-normal">
                        Shared, for the whole stack&apos;s shared agents
                    </Label>
                </div>
            ) : null}
            <InputError message={error} />
        </>
    );
}
