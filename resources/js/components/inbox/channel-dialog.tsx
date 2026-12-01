import { Form } from '@inertiajs/react';
import { toast } from 'sonner';
import { DialogFormFooter } from '@/components/dialog-form-footer';
import { ChannelFormFields } from '@/components/inbox/channel-form-fields';
import type { IChannelFormFieldsProps } from '@/components/inbox/channel-form-fields';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    CONVERSATION_CHANGE_PROPS,
    conversationTitle,
} from '@/lib/conversation-helpers';
import type { TConversationData } from '@/lib/conversation-helpers';
import { update as updateChannel } from '@/routes/inbox/channel';
import { store as storeChannel } from '@/routes/inbox/channels';

export interface IChannelDialogProps {
    open: boolean;
    onOpenChange(open: boolean): void;
    /** The channel to edit; without one, it makes a new channel and opens it. */
    conversation?: TConversationData;
}

const COPY = {
    new: {
        title: 'New channel',
        description: "A named place for a topic, a team or a tool's alerts.",
        submit: 'Create channel',
        success: 'Channel created',
        error: 'The channel was not created',
    },
    edit: {
        title: 'Edit channel',
        description: 'Everyone in it sees the new name and description.',
        submit: 'Save',
        success: 'Channel saved',
        error: 'The channel was not saved',
    },
};

/** New channel, or Edit channel: its name, description and who can join. */
export function ChannelDialog({
    open,
    onOpenChange,
    conversation,
}: IChannelDialogProps) {
    const copy = conversation ? COPY.edit : COPY.new;
    const close = (): void => onOpenChange(false);
    const defaults: IChannelFormFieldsProps['defaults'] = conversation && {
        name: conversationTitle(conversation),
        description: conversation.description,
        visibility: conversation.visibility ?? 'public',
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{copy.title}</DialogTitle>
                    <DialogDescription>{copy.description}</DialogDescription>
                </DialogHeader>
                {open ? (
                    <Form
                        {...(conversation
                            ? updateChannel.form(conversation.public_id)
                            : storeChannel.form())}
                        options={
                            conversation
                                ? {
                                      only: CONVERSATION_CHANGE_PROPS,
                                      preserveScroll: true,
                                  }
                                : undefined
                        }
                        disableWhileProcessing
                        onSuccess={() => {
                            toast.success(copy.success);
                            close();
                        }}
                        onError={() => toast.error(copy.error)}
                        className="grid gap-3.5"
                    >
                        {({ processing, errors }) => (
                            <>
                                <ChannelFormFields
                                    defaults={defaults}
                                    errors={errors}
                                />
                                <DialogFormFooter
                                    submitLabel={copy.submit}
                                    processing={processing}
                                    canSubmit
                                    onCancel={close}
                                />
                            </>
                        )}
                    </Form>
                ) : null}
            </DialogContent>
        </Dialog>
    );
}
