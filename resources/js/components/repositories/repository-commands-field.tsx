import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { listFieldError } from '@/lib/repository-form';

export interface IRepositoryCommandsFieldProps {
    name: 'setup_commands' | 'test_commands';
    label: string;
    help: string;
    placeholder: string;
    defaultValue: string[];
    errors: Record<string, string | undefined>;
}

/**
 * A textarea of commands, one per line. The form turns it into a list.
 */
export function RepositoryCommandsField({
    name,
    label,
    help,
    placeholder,
    defaultValue,
    errors,
}: IRepositoryCommandsFieldProps) {
    const id = `repository-${name}`;

    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Textarea
                id={id}
                name={name}
                rows={3}
                defaultValue={defaultValue.join('\n')}
                placeholder={placeholder}
                className="font-mono text-xs"
                aria-describedby={`${id}-help`}
            />
            <p id={`${id}-help`} className="text-sm text-muted-foreground">
                {help}
            </p>
            <InputError message={listFieldError(errors, name)} />
        </div>
    );
}
