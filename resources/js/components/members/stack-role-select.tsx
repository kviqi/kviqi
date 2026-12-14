import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';

type TStackRole = App.Enums.StackRole;

export interface IStackRoleSelectProps {
    value: TStackRole;
    className?: string;
    'aria-label'?: string;
    onChange(value: TStackRole): void;
}

/** Picks member, admin or guest. A guest sees only the projects they're added to. */
export function StackRoleSelect({
    value,
    className,
    'aria-label': ariaLabel,
    onChange,
}: IStackRoleSelectProps) {
    return (
        <Select
            value={value}
            onValueChange={(next) => onChange(next as TStackRole)}
        >
            <SelectTrigger
                aria-label={ariaLabel}
                className={cn('h-11 rounded-lg sm:h-9', className)}
            >
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                <SelectItem value="member">Member</SelectItem>
                <SelectItem value="admin">Admin</SelectItem>
                <SelectItem value="guest">Guest</SelectItem>
            </SelectContent>
        </Select>
    );
}
