import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';

export interface IAgentActiveFieldProps {
    checked: boolean;
    onChange(checked: boolean): void;
    error?: string;
}

/** Whether an agent takes work; sent as a hidden 1 or 0. */
export function AgentActiveField({
    checked,
    onChange,
    error,
}: IAgentActiveFieldProps) {
    return (
        <div className="flex min-h-11 items-center gap-3 sm:min-h-0">
            <input type="hidden" name="active" value={checked ? '1' : '0'} />
            <Checkbox
                id="agent-active"
                checked={checked}
                onCheckedChange={(next) => onChange(next === true)}
            />
            <Label htmlFor="agent-active">Active</Label>
            <InputError message={error} />
        </div>
    );
}
