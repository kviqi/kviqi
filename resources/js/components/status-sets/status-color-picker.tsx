import type { CSSProperties } from 'react';
import { statusColorChoices } from '@/components/status-sets/status-color-presets';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

export interface IStatusColorPickerProps {
    color: string | null;
    /** The status's name, for the button's label. */
    statusName: string;
    onChange(color: string): void;
}

function swatchStyle(color: string | null): CSSProperties {
    return { '--swatch': color ?? 'var(--muted-foreground)' } as CSSProperties;
}

/** The status's color as a swatch that opens a row of preset swatches. */
export function StatusColorPicker({
    color,
    statusName,
    onChange,
}: IStatusColorPickerProps) {
    const choices = statusColorChoices(color);
    const selected = color?.toUpperCase() ?? null;

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    aria-label={`Color for ${statusName}`}
                    className="group/swatch flex size-11 shrink-0 items-center justify-center rounded-lg focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:size-7"
                >
                    <span
                        aria-hidden
                        className="size-[22px] rounded-md bg-(--swatch) shadow-[inset_0_0_0_1px_rgb(0_0_0/0.08)] group-data-[state=open]/swatch:ring-2 group-data-[state=open]/swatch:ring-(--swatch) group-data-[state=open]/swatch:ring-offset-2 group-data-[state=open]/swatch:ring-offset-background"
                        style={swatchStyle(color)}
                    />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="start"
                className="grid min-w-0 grid-cols-6 gap-1.5 rounded-[10px] p-2 shadow-lg sm:grid-cols-12"
            >
                {choices.map((choice) => (
                    <DropdownMenuItem
                        key={choice}
                        aria-label={choice}
                        aria-current={selected === choice ? 'true' : undefined}
                        className={cn(
                            'size-8 rounded-md bg-(--swatch) p-0 shadow-[inset_0_0_0_1px_rgb(0_0_0/0.08)] focus:bg-(--swatch) focus:ring-2 focus:ring-ring focus:ring-offset-2 focus:ring-offset-popover sm:size-5',
                            selected === choice &&
                                'ring-[1.5px] ring-foreground ring-offset-2 ring-offset-popover',
                        )}
                        style={swatchStyle(choice)}
                        onSelect={() => onChange(choice)}
                    />
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
