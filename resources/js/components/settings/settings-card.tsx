import type { ElementType, ReactNode } from 'react';
import { useId } from 'react';
import { FORM_INPUT_SIZE_CLASS } from '@/lib/form-field-classes';
import { cn } from '@/lib/utils';

export interface ISettingsCardProps {
    title: string;
    description?: ReactNode;
    /** A link or button beside the title. */
    action?: ReactNode;
    /** Rendered as a `form` when the card is one, otherwise a `section`. */
    as?: ElementType;
    className?: string;
    children: ReactNode;
}

/**
 * One section of a settings page: a titled card of label and control rows,
 * with an optional footer such as `SettingsSaveFooter`.
 */
export function SettingsCard({
    title,
    description,
    action,
    as: Component = 'section',
    className,
    children,
}: ISettingsCardProps) {
    const titleId = useId();

    return (
        <Component
            // A `div` has no role of its own, so the title would not name it.
            role={Component === 'div' ? 'group' : undefined}
            aria-labelledby={titleId}
            className={cn(
                'rounded-xl border bg-card text-card-foreground',
                FORM_INPUT_SIZE_CLASS,
                className,
            )}
        >
            <div className="flex items-start gap-3 px-5 pt-4 pb-1">
                <div className="min-w-0 flex-1">
                    <h2 id={titleId} className="text-base font-bold">
                        {title}
                    </h2>
                    {description ? (
                        <div className="mt-0.5 text-[13.5px] text-muted-foreground">
                            {description}
                        </div>
                    ) : null}
                </div>
                {action ? <div className="shrink-0">{action}</div> : null}
            </div>
            <div className="mt-2">{children}</div>
        </Component>
    );
}

export interface ISettingsRowProps {
    label: ReactNode;
    hint?: ReactNode;
    /** The id of the control the label is for. Leave empty for a group. */
    htmlFor?: string;
    /** The id given to the label, for a group's `aria-labelledby`. */
    labelId?: string;
    children: ReactNode;
}

/** A label (and hint) on the left and its control on the right; stacked on phones. */
export function SettingsRow({
    label,
    hint,
    htmlFor,
    labelId,
    children,
}: ISettingsRowProps) {
    const Label = htmlFor ? 'label' : 'span';

    return (
        <div className="grid items-start gap-2 border-t border-border/60 px-5 py-3.5 first:border-t-0 sm:grid-cols-[200px_minmax(0,1fr)] sm:gap-4">
            <div className="sm:pt-2">
                <Label
                    id={labelId}
                    htmlFor={htmlFor}
                    className="block text-sm font-semibold"
                >
                    {label}
                </Label>
                {hint ? (
                    <span className="mt-0.5 block text-[12.5px] text-muted-foreground">
                        {hint}
                    </span>
                ) : null}
            </div>
            <div className="min-w-0">{children}</div>
        </div>
    );
}
