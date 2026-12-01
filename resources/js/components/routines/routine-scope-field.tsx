import { DialogFormField } from '@/components/dialog-form-field';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { containerKindLabel } from '@/lib/container-label';

type TContainerData = App.Actions.Container.Data.ContainerData;

/** Radix Select can't hold an empty value, so "no scope" has its own. */
const NO_SCOPE = 'none';

export interface IRoutineScopeFieldProps {
    containers: TContainerData[];
    value: string | null;
    onChange(value: string | null): void;
    error?: string;
}

/** The one project, list or sprint a routine covers, or none. */
export function RoutineScopeField({
    containers,
    value,
    onChange,
    error,
}: IRoutineScopeFieldProps) {
    return (
        <DialogFormField
            label="Scope"
            htmlFor="routine-scope"
            hint="Optional. Without one it sees what any run sees: workspace-wide projects."
            error={error}
        >
            <Select
                value={value ?? NO_SCOPE}
                onValueChange={(next) =>
                    onChange(next === NO_SCOPE ? null : next)
                }
            >
                <SelectTrigger
                    id="routine-scope"
                    className="h-11 w-full rounded-lg text-[14.5px] sm:h-[38px]"
                >
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value={NO_SCOPE}>No scope</SelectItem>
                    {containers.map((container) => (
                        <SelectItem
                            key={container.public_id}
                            value={container.public_id}
                        >
                            {container.name}
                            <span className="text-muted-foreground">
                                {containerKindLabel(container)}
                            </span>
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </DialogFormField>
    );
}
