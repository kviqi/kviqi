import { ArrowUp } from 'lucide-react';
import type { ReactNode } from 'react';
import { ComposerSendButton } from '@/components/task-comments/composer-box';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

/** Around the box, clear of a phone's home bar. */
export const COMPACT_COMPOSER_FORM_CLASS =
    'relative shrink-0 px-3 pt-1 pb-[calc(0.75rem+env(safe-area-inset-bottom))] md:px-4 md:pb-4';

/** The borderless textarea that sits in the box. */
export const COMPACT_COMPOSER_TEXTAREA_CLASS =
    'block field-sizing-content max-h-60 min-h-14 min-w-0 flex-1 resize-none bg-transparent px-3 py-2.5 text-sm leading-normal outline-none placeholder:text-muted-foreground';

export interface ICompactComposerBoxProps {
    /** The textarea. */
    children: ReactNode;
    /** Rows above the text, such as the tasks the chat is about. */
    context?: ReactNode;
    /** The id the textarea's `aria-describedby` points at. */
    hintId?: string;
    /** What sending does. How to send is always there for screen readers. */
    hint?: string;
    processing: boolean;
    canSend?: boolean;
    /** Types an `@`; only in chats and channels. */
    onMention?(): void;
}

/**
 * The chat panel's message box, for its first message and its replies: what
 * the chat is about on top, then the text with Send beside it.
 */
export function CompactComposerBox({
    children,
    context,
    hintId,
    hint = '',
    processing,
    canSend = true,
    onMention,
}: ICompactComposerBoxProps) {
    return (
        <div className="flex flex-wrap items-end overflow-hidden rounded-xl border border-input bg-background shadow-xs transition-colors focus-within:border-muted-foreground/60">
            {context}
            {children}
            {onMention ? (
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    onClick={onMention}
                    aria-label="Mention someone"
                    title="Mention someone"
                    className="my-2 size-11 shrink-0 text-base md:size-8"
                >
                    @
                </Button>
            ) : null}
            <div className="p-2">
                <ComposerSendButton
                    label="Send"
                    icon={ArrowUp}
                    processing={processing}
                    disabled={!canSend}
                />
            </div>
            <p
                id={hintId}
                className={cn(
                    'basis-full px-3 pb-2 text-xs text-muted-foreground',
                    hint === '' && 'sr-only',
                )}
            >
                <span className="sr-only">
                    Enter to send, Shift + Enter for a new line.{' '}
                </span>
                {hint}
            </p>
        </div>
    );
}
