import { Form } from '@inertiajs/react';
import { useId } from 'react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { CHAT_TITLE_MAX_LENGTH } from '@/lib/conversation-helpers';
import { update as updateConversation } from '@/routes/inbox';

export interface IChatRenameFormProps {
    conversationPublicId: string;
    title: string;
}

/**
 * Renames a chat from the details panel.
 */
export function ChatRenameForm({
    conversationPublicId,
    title,
}: IChatRenameFormProps) {
    const inputId = useId();

    return (
        <Form
            {...updateConversation.form(conversationPublicId)}
            options={{ preserveScroll: true }}
            setDefaultsOnSuccess
            onSuccess={() => toast.success('Chat renamed')}
            onError={() => toast.error('The chat was not renamed')}
            className="grid gap-2"
        >
            {({ processing, errors, isDirty }) => (
                <>
                    <Label htmlFor={inputId}>Chat name</Label>
                    <div className="flex gap-2">
                        <Input
                            id={inputId}
                            name="title"
                            defaultValue={title}
                            required
                            maxLength={CHAT_TITLE_MAX_LENGTH}
                            aria-invalid={errors.title ? true : undefined}
                        />
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={processing || !isDirty}
                            className="min-h-9"
                        >
                            {processing ? <Spinner /> : null}
                            Rename
                        </Button>
                    </div>
                    <InputError message={errors.title} />
                </>
            )}
        </Form>
    );
}
