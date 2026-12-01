import type { ReactNode } from 'react';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';

/**
 * A borderless value in a property cell: plain text until focused, while
 * staying a real button, input or select. 44px tall on touch screens.
 */
export const PROPERTY_VALUE_CLASS =
    'h-7 min-h-0 w-full rounded-md border-0 bg-transparent px-0 py-0 text-sm text-foreground shadow-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:text-sm dark:bg-transparent pointer-coarse:h-11';

export interface IPropertyCellProps {
    label: string;
    /** The control's id, so the label focuses it. Omit for other values. */
    htmlFor?: string;
    /** Changed and not saved yet: tinted like the save bar. */
    isEdited?: boolean;
    className?: string;
    children: ReactNode;
}

/** One property in the task's grid: a small label above its value. */
export function PropertyCell({
    label,
    htmlFor,
    isEdited = false,
    className,
    children,
}: IPropertyCellProps) {
    return (
        <div
            className={cn(
                'min-w-0 rounded-lg px-3 py-2 transition-colors focus-within:bg-muted/60 hover:bg-muted/60',
                isEdited &&
                    'bg-warning/10 ring-1 ring-warning/40 ring-inset focus-within:bg-warning/15 hover:bg-warning/15',
                className,
            )}
        >
            <dt className="mb-0.5 truncate text-xs text-muted-foreground">
                {htmlFor ? <label htmlFor={htmlFor}>{label}</label> : label}
                {isEdited ? <span className="sr-only"> (changed)</span> : null}
            </dt>
            <dd className="flex min-h-7 min-w-0 items-center">{children}</dd>
        </div>
    );
}

export interface IPropertySelectOption {
    value: string;
    label: string;
    icon?: ReactNode;
}

export interface IPropertySelectProps {
    id: string;
    /** `'none'` means "not set", shown muted as "Add". */
    value: string;
    options: IPropertySelectOption[];
    onValueChange(value: string): void;
}

export function PropertySelect({
    id,
    value,
    options,
    onValueChange,
}: IPropertySelectProps) {
    return (
        <Select value={value} onValueChange={onValueChange}>
            <SelectTrigger
                id={id}
                className={cn(
                    PROPERTY_VALUE_CLASS,
                    'justify-start gap-1.5 whitespace-nowrap data-[size=default]:h-7 pointer-coarse:data-[size=default]:h-11 [&>svg:last-child]:hidden',
                    value === 'none' && 'text-muted-foreground',
                )}
            >
                {value === 'none' ? 'Add' : <SelectValue />}
            </SelectTrigger>
            <SelectContent className="z-[60]">
                {options.map((option) => (
                    <SelectItem key={option.value} value={option.value}>
                        {option.icon}
                        {option.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
