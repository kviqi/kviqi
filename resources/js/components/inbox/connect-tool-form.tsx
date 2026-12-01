import type { Page } from '@inertiajs/core';
import { Form } from '@inertiajs/react';
import { useId, useState } from 'react';
import { toast } from 'sonner';
import { AgentPictureField } from '@/components/agents/agent-picture-field';
import { DialogFormField } from '@/components/dialog-form-field';
import { DialogFormFooter } from '@/components/dialog-form-footer';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { TOOL_NAME_MAX_LENGTH } from '@/lib/conversation-helpers';
import type { TConnectedChannelToolData } from '@/lib/conversation-helpers';
import { TOOL_EMOJI_OPTIONS } from '@/lib/tool-emoji';
import { store as storeTool } from '@/routes/inbox/tools';

export interface IConnectToolFormProps {
    conversationPublicId: string;
    onConnected(connected: TConnectedChannelToolData): void;
    onCancel(): void;
}

/** The new key, which the server flashes this once after connecting. */
function createdTool(page: Page): TConnectedChannelToolData {
    return (page.flash as { created_tool: TConnectedChannelToolData })
        .created_tool;
}

/** A tool's picture and name, then Connect. */
export function ConnectToolForm({
    conversationPublicId,
    onConnected,
    onCancel,
}: IConnectToolFormProps) {
    const id = useId();
    const [emoji, setEmoji] = useState<string | null>('🚨');

    return (
        <Form
            {...storeTool.form(conversationPublicId)}
            options={{ only: ['tools'], preserveScroll: true }}
            disableWhileProcessing
            onSuccess={(page) => onConnected(createdTool(page))}
            onError={() => toast.error('The tool was not connected')}
            className="grid gap-3.5"
        >
            {({ processing, errors }) => (
                <>
                    {emoji ? (
                        <input
                            type="hidden"
                            name="avatar_emoji"
                            value={emoji}
                        />
                    ) : null}
                    <div className="flex items-start gap-2.5">
                        <AgentPictureField
                            value={emoji}
                            onChange={setEmoji}
                            pickerLabel="Tool picture"
                            options={TOOL_EMOJI_OPTIONS}
                        />
                        <div className="min-w-0 flex-1">
                            <DialogFormField
                                label="Name"
                                htmlFor={`${id}-name`}
                                error={errors.name}
                            >
                                <Input
                                    id={`${id}-name`}
                                    name="name"
                                    required
                                    autoFocus
                                    maxLength={TOOL_NAME_MAX_LENGTH}
                                    placeholder="Error reporter"
                                    autoComplete="off"
                                />
                            </DialogFormField>
                        </div>
                    </div>
                    <InputError message={errors.avatar_emoji} />
                    <DialogFormFooter
                        submitLabel="Connect"
                        processing={processing}
                        canSubmit
                        onCancel={onCancel}
                    />
                </>
            )}
        </Form>
    );
}
