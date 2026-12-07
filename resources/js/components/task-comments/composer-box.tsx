import { SendHorizontal } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { KeyboardEvent, ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';

/** The borderless textarea that sits in a composer box. */
export const COMPOSER_TEXTAREA_CLASS =
    'block w-full resize-none rounded-[10px] border-0 bg-transparent px-3 py-2.5 text-[14.5px] leading-normal text-foreground outline-none placeholder:text-muted-foreground disabled:opacity-60';

/** Quiet 30px buttons in a composer's toolbar, 44px on touch screens. */
export const COMPOSER_TOOL_BUTTON_CLASS =
    'inline-flex size-[30px] shrink-0 items-center justify-center rounded-[7px] text-[16px] text-foreground/75 transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none pointer-coarse:size-11';

/** Ctrl or Cmd with Enter sends, as in Messages. */
export function submitOnModEnter(
    event: KeyboardEvent<HTMLTextAreaElement>,
): void {
    if (event.key === 'Enter' && (event.metaKey || event.ctrlKey)) {
        event.preventDefault();
        event.currentTarget.form?.requestSubmit();
    }
}

export interface IComposerBoxProps {
    /** The textarea, and anything that floats over it. */
    children: ReactNode;
    /** The row under the text: switches and tools first, the send button last. */
    toolbar: ReactNode;
    className?: string;
}

/** A bordered box with the text on top and a row of tools under it. */
export function ComposerBox({
    children,
    toolbar,
    className,
}: IComposerBoxProps) {
    return (
        <div
            className={cn(
                'rounded-[10px] border border-input bg-background transition-shadow focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50',
                className,
            )}
        >
            <div className="relative">{children}</div>
            <div className="flex flex-wrap items-center gap-1.5 px-2 pt-1 pb-2">
                {toolbar}
            </div>
        </div>
    );
}

export interface IComposerSendButtonProps {
    label: string;
    processing: boolean;
    disabled: boolean;
    /** The arrow on the button; a sideways one by default. */
    icon?: LucideIcon;
}

/** The primary send button at the end of a composer's toolbar. */
export function ComposerSendButton({
    label,
    processing,
    disabled,
    icon: Icon = SendHorizontal,
}: IComposerSendButtonProps) {
    return (
        <button
            type="submit"
            aria-label={label}
            title={label}
            disabled={disabled || processing}
            className="ml-auto inline-flex h-8 w-9 shrink-0 items-center justify-center rounded-[7px] bg-primary text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none disabled:opacity-50 pointer-coarse:size-11"
        >
            {processing ? (
                <Spinner className="size-4" />
            ) : (
                <Icon className="size-4" aria-hidden />
            )}
        </button>
    );
}

export interface IComposerCancelAndSubmitProps {
    submitLabel: string;
    processing: boolean;
    disabled: boolean;
    onCancel(): void;
}

/** Cancel and a worded submit, for replying to or editing a comment. */
export function ComposerCancelAndSubmit({
    submitLabel,
    processing,
    disabled,
    onCancel,
}: IComposerCancelAndSubmitProps) {
    return (
        <span className="ml-auto flex gap-1.5">
            <Button
                type="button"
                variant="outline"
                size="sm"
                disabled={processing}
                onClick={onCancel}
                className="pointer-coarse:h-11"
            >
                Cancel
            </Button>
            <Button
                type="submit"
                size="sm"
                disabled={disabled || processing}
                className="pointer-coarse:h-11"
            >
                {processing ? <Spinner /> : null}
                {submitLabel}
            </Button>
        </span>
    );
}
