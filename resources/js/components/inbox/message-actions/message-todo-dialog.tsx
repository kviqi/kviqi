import { useId, useState } from 'react';
import type { FormEvent } from 'react';
import { useMessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';
import { useMessageListContext } from '@/components/inbox/message-actions/message-list-context';
import { QuotedMessage } from '@/components/inbox/message-actions/quoted-message';
import { TodoRemindField } from '@/components/inbox/message-actions/todo-remind-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { remindChoiceValue, remindPresetDate } from '@/lib/message-reminders';
import type { TTodoRemindChoice } from '@/lib/message-reminders';
import { toDateTimeLocalValue } from '@/lib/todo-helpers';

export interface IMessageTodoDialogProps {
    initialRemind: TTodoRemindChoice;
    onClose(): void;
}

/**
 * Saves a message to your todos, with a title, your note and an optional
 * reminder. Opened from "Pick a date and time…" it is a reminder first. A
 * blank title gets the server's default, the author and the start of the
 * message, which the placeholder shows.
 */
export function MessageTodoDialog({
    initialRemind,
    onClose,
}: IMessageTodoDialogProps) {
    const { message, createTodo } = useMessageActionsContext();
    const { conversationLabel } = useMessageListContext();
    const titleId = useId();
    const noteId = useId();
    const [title, setTitle] = useState('');
    const [note, setNote] = useState('');
    const [remind, setRemind] = useState(initialRemind);
    const [customAt, setCustomAt] = useState(() =>
        toDateTimeLocalValue(remindPresetDate('tomorrow').toISOString()),
    );
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [isSaving, setIsSaving] = useState(false);
    const isReminder = initialRemind === 'custom';

    const submit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();
        setIsSaving(true);
        createTodo(
            {
                title: title.trim() || null,
                description: note.trim() || null,
                remind_at: remindChoiceValue(remind, customAt),
            },
            {
                onSuccess: onClose,
                onError: setErrors,
                onFinish: () => setIsSaving(false),
            },
        );
    };

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="rounded-2xl sm:max-w-md">
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            {isReminder ? 'Remind me later' : 'Add to todos'}
                        </DialogTitle>
                        <DialogDescription>
                            Saves this message to your todos, with your own
                            note.
                        </DialogDescription>
                    </DialogHeader>
                    <QuotedMessage
                        message={message}
                        conversationLabel={conversationLabel}
                    />
                    <div className="grid gap-2">
                        <Label htmlFor={titleId}>Title</Label>
                        <Input
                            id={titleId}
                            value={title}
                            maxLength={255}
                            placeholder={`${message.author.name}: ${message.body.replace(/\s+/g, ' ').trim()}`}
                            onChange={(event) => setTitle(event.target.value)}
                            aria-invalid={errors.title ? true : undefined}
                        />
                        <InputError message={errors.title} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor={noteId}>Note</Label>
                        <Textarea
                            id={noteId}
                            rows={3}
                            value={note}
                            placeholder="Optional"
                            onChange={(event) => setNote(event.target.value)}
                            aria-invalid={errors.description ? true : undefined}
                            className="resize-none"
                        />
                        <InputError message={errors.description} />
                    </div>
                    <TodoRemindField
                        choice={remind}
                        onChoiceChange={setRemind}
                        customValue={customAt}
                        onCustomValueChange={setCustomAt}
                        error={errors.remind_at}
                    />
                    <InputError message={errors.message} />
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                            disabled={isSaving}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" disabled={isSaving}>
                            {isSaving ? <Spinner /> : null}
                            {isReminder ? 'Set reminder' : 'Add to todos'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
