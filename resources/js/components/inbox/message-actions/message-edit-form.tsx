import { useEffect, useRef, useState } from 'react';
import type { FormEvent, KeyboardEvent } from 'react';
import { useMessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { isPlainEnter } from '@/lib/composer-keys';

/**
 * Edits your own message in place. Enter saves, Shift + Enter adds a line,
 * and Esc cancels.
 */
export function MessageEditForm() {
    const { message, edit, stopEdit } = useMessageActionsContext();
    const textareaRef = useRef<HTMLTextAreaElement>(null);
    const [body, setBody] = useState(message.body);
    const [error, setError] = useState<string | undefined>(undefined);
    const [isSaving, setIsSaving] = useState(false);

    useEffect(() => {
        const textarea = textareaRef.current;
        textarea?.focus();
        textarea?.setSelectionRange(
            textarea.value.length,
            textarea.value.length,
        );
    }, []);

    const save = (event?: FormEvent): void => {
        event?.preventDefault();

        if (body.trim() === message.body.trim()) {
            stopEdit();

            return;
        }

        setIsSaving(true);
        edit(body, {
            onSuccess: stopEdit,
            onError: (errors) => setError(errors.body),
            onFinish: () => setIsSaving(false),
        });
    };

    const handleKeyDown = (event: KeyboardEvent<HTMLTextAreaElement>): void => {
        if (event.key === 'Escape') {
            event.preventDefault();
            stopEdit();
        } else if (isPlainEnter(event)) {
            event.preventDefault();
            save();
        }
    };

    return (
        <form onSubmit={save} className="mt-1 space-y-2">
            <label htmlFor={`edit-${message.public_id}`} className="sr-only">
                Edit message
            </label>
            <Textarea
                ref={textareaRef}
                id={`edit-${message.public_id}`}
                value={body}
                rows={2}
                required
                readOnly={isSaving}
                onChange={(event) => setBody(event.target.value)}
                onKeyDown={handleKeyDown}
                aria-invalid={error ? true : undefined}
                className="max-h-60 min-h-16 resize-y rounded-lg border-primary bg-background text-[15px] leading-normal shadow-none focus-visible:border-primary focus-visible:ring-primary/30"
            />
            <InputError message={error} />
            <div className="flex flex-wrap items-center gap-2">
                <Button
                    type="submit"
                    size="sm"
                    disabled={isSaving || body.trim() === ''}
                >
                    {isSaving ? <Spinner /> : null}
                    Save
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={stopEdit}
                    disabled={isSaving}
                >
                    Cancel
                </Button>
                <span className="text-xs text-muted-foreground">
                    Esc to cancel · Enter to save
                </span>
            </div>
        </form>
    );
}
