import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { containerKindLabel } from '@/lib/container-label';

export interface ITaskContainerFieldProps {
    id: string;
    containers: App.Actions.Container.Data.SidebarContainerData[];
    value: string;
    onChange(containerPublicId: string): void;
    error?: string;
}

/**
 * Picks the container a new task goes in, each shown with its kind.
 */
export function TaskContainerField({
    id,
    containers,
    value,
    onChange,
    error,
}: ITaskContainerFieldProps) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>Container</Label>
            {containers.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    You have no containers to add tasks to yet.
                </p>
            ) : (
                <Select value={value} onValueChange={onChange}>
                    <SelectTrigger
                        id={id}
                        className="h-10 w-full"
                        aria-invalid={error ? true : undefined}
                    >
                        <SelectValue placeholder="Choose a container" />
                    </SelectTrigger>
                    <SelectContent className="max-h-72">
                        {containers.map((container) => (
                            <SelectItem
                                key={container.public_id}
                                value={container.public_id}
                            >
                                <span className="truncate font-medium">
                                    {container.name}
                                </span>
                                <span className="text-muted-foreground">
                                    · {containerKindLabel(container)}
                                </span>
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            )}
            <InputError message={error} />
        </div>
    );
}
