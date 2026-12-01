import * as ToggleGroupPrimitive from '@radix-ui/react-toggle-group';
import type { LucideIcon } from 'lucide-react';
import { cn } from '@/lib/utils';

export interface ISegmentedControlOption<TValue extends string> {
    value: TValue;
    label: string;
    icon?: LucideIcon;
}

export interface ISegmentedControlProps<TValue extends string> {
    value: TValue;
    options: ISegmentedControlOption<TValue>[];
    onChange(value: TValue): void;
    /** Names the group when no visible label does. */
    'aria-label'?: string;
    'aria-labelledby'?: string;
    disabled?: boolean;
    /** `sm` is a compact tray for toolbars, such as a conversation's. */
    size?: 'default' | 'sm';
    className?: string;
}

/**
 * A few choices side by side in a gray tray; the chosen one sits on a white
 * tile. Arrow keys move between them, and one is always chosen.
 */
export function SegmentedControl<TValue extends string>({
    value,
    options,
    onChange,
    disabled = false,
    size = 'default',
    className,
    ...labelProps
}: ISegmentedControlProps<TValue>) {
    return (
        <ToggleGroupPrimitive.Root
            type="single"
            value={value}
            onValueChange={(next) => {
                if (next !== '') {
                    onChange(next as TValue);
                }
            }}
            disabled={disabled}
            className={cn(
                'inline-flex w-max max-w-full gap-0.5 bg-muted',
                size === 'sm' ? 'rounded-lg p-0.5' : 'rounded-[9px] p-[3px]',
                className,
            )}
            {...labelProps}
        >
            {options.map(({ value: optionValue, label, icon: Icon }) => (
                <ToggleGroupPrimitive.Item
                    key={optionValue}
                    value={optionValue}
                    className={cn(
                        'inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-[7px] font-medium whitespace-nowrap text-muted-foreground transition-colors outline-none sm:flex-none',
                        size === 'sm'
                            ? 'px-2.5 text-[12.5px] sm:min-h-[26px]'
                            : 'px-3 text-[13.5px] sm:min-h-[30px]',
                        'hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:pointer-events-none disabled:opacity-50',
                        'data-[state=on]:bg-background data-[state=on]:font-semibold data-[state=on]:text-foreground data-[state=on]:shadow-xs dark:data-[state=on]:bg-accent',
                    )}
                >
                    {Icon ? <Icon className="size-3.5" aria-hidden /> : null}
                    {label}
                </ToggleGroupPrimitive.Item>
            ))}
        </ToggleGroupPrimitive.Root>
    );
}
