import { Link2 } from 'lucide-react';
import { useId, useState } from 'react';
import type { FormEvent } from 'react';
import { useMessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';
import { useMessageListContext } from '@/components/inbox/message-actions/message-list-context';
import { QuotedMessage } from '@/components/inbox/message-actions/quoted-message';
import { TaskContainerField } from '@/components/inbox/message-actions/task-container-field';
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
import { useTaskContainerChoices } from '@/hooks/use-task-container-choices';
import {
    TASK_TITLE_MAX_LENGTH,
    messageTaskData,
    messageTaskTitle,
    rememberLastContainer,
} from '@/lib/message-task';

export interface IMessageTaskDialogProps {
    onClose(): void;
}

/**
 * Makes a task from a message, in a container you pick (the one you used
 * last comes first). The title starts as the message's first line and the
 * description as the whole message; both are editable. The task links back
 * to the message for the people in this conversation.
 */
export function MessageTaskDialog({ onClose }: IMessageTaskDialogProps) {
    const { message, createTask } = useMessageActionsContext();
    const { conversationLabel } = useMessageListContext();
    const containers = useTaskContainerChoices();
    const containerId = useId();
    const titleId = useId();
    const descriptionId = useId();
    const [containerPublicId, setContainerPublicId] = useState(
        containers[0]?.public_id ?? '',
    );
    const [title, setTitle] = useState(() => messageTaskTitle(message.body));
    const [description, setDescription] = useState(message.body);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [isSaving, setIsSaving] = useState(false);

    const submit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();
        setIsSaving(true);
        createTask(messageTaskData(containerPublicId, title, description), {
            onSuccess: () => {
                rememberLastContainer(containerPublicId);
                onClose();
            },
            onError: setErrors,
            onFinish: () => setIsSaving(false),
        });
    };

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="gap-0 overflow-hidden rounded-2xl p-0 sm:max-w-lg">
                <form onSubmit={submit}>
                    <div className="grid gap-4 px-5 pt-5 pb-5">
                        <DialogHeader>
                            <DialogTitle>Make a task</DialogTitle>
                            <DialogDescription className="sr-only">
                                Makes a task from this message, in the container
                                you pick.
                            </DialogDescription>
                        </DialogHeader>
                        <QuotedMessage
                            message={message}
                            conversationLabel={conversationLabel}
                        />
                        <TaskContainerField
                            id={containerId}
                            containers={containers}
                            value={containerPublicId}
                            onChange={setContainerPublicId}
                            error={errors.container_public_id}
                        />
                        <div className="grid gap-2">
                            <Label htmlFor={titleId}>Title</Label>
                            <Input
                                id={titleId}
                                value={title}
                                required
                                maxLength={TASK_TITLE_MAX_LENGTH}
                                onChange={(event) =>
                                    setTitle(event.target.value)
                                }
                                aria-invalid={errors.title ? true : undefined}
                                className="h-10"
                            />
                            <InputError message={errors.title} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor={descriptionId}>Description</Label>
                            <Textarea
                                id={descriptionId}
                                rows={4}
                                value={description}
                                placeholder="Optional"
                                onChange={(event) =>
                                    setDescription(event.target.value)
                                }
                                aria-invalid={
                                    errors.description ? true : undefined
                                }
                                className="max-h-60 resize-none"
                            />
                            <InputError message={errors.description} />
                        </div>
                        <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                            <Link2 className="size-3.5 shrink-0" aria-hidden />
                            Links back to this message. Only people in this chat
                            see the link.
                        </p>
                        <InputError message={errors.message ?? errors.type} />
                    </div>
                    <DialogFooter bleed={false} className="px-5 py-4">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                            disabled={isSaving}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            disabled={isSaving || containerPublicId === ''}
                        >
                            {isSaving ? <Spinner /> : null}
                            Create task
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
