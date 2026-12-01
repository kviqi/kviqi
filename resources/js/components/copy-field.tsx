import { Button } from '@/components/ui/button';
import { copyWithToast } from '@/hooks/use-clipboard';

export interface ICopyFieldProps {
    /** Names the value in the toast and the Copy button, and heads the field unless `hideLabel`. */
    label: string;
    hint?: string;
    value: string;
    hideLabel?: boolean;
}

/** A value in monospace, such as a key or a command, with a Copy button. */
export function CopyField({
    label,
    hint,
    value,
    hideLabel = false,
}: ICopyFieldProps) {
    return (
        // `grid-cols-1` lets the column shrink below a long value, so it truncates instead of overflowing.
        <div className="grid min-w-0 grid-cols-1 gap-1.5">
            {hideLabel ? null : (
                <span className="text-[13px] leading-none font-semibold">
                    {label}
                </span>
            )}
            {hint ? (
                <span className="text-[12.5px] text-muted-foreground">
                    {hint}
                </span>
            ) : null}
            <div className="flex h-11 items-center gap-2 rounded-lg border border-input bg-muted/60 pr-1.5 pl-3 sm:h-[38px]">
                <code className="min-w-0 flex-1 truncate font-mono text-[12.5px]">
                    {value}
                </code>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => void copyWithToast(value, label)}
                    aria-label={`Copy the ${label.toLowerCase()}`}
                    className="h-[30px] shrink-0 rounded-[7px] max-sm:h-9"
                >
                    Copy
                </Button>
            </div>
        </div>
    );
}
