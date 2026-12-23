import { AgentPictureField } from '@/components/agents/agent-picture-field';
import { DialogFormField } from '@/components/dialog-form-field';
import { Input } from '@/components/ui/input';

export interface IAgentNameFieldProps {
    defaultName: string;
    avatarEmoji: string | null;
    onAvatarEmojiChange(emoji: string | null): void;
    error?: string;
}

/** The agent's picture with its name beside it. */
export function AgentNameField({
    defaultName,
    avatarEmoji,
    onAvatarEmojiChange,
    error,
}: IAgentNameFieldProps) {
    return (
        <div className="flex items-start gap-2.5">
            <AgentPictureField
                value={avatarEmoji}
                onChange={onAvatarEmojiChange}
            />
            <div className="flex-1">
                <DialogFormField
                    label="Name"
                    htmlFor="agent-name"
                    error={error}
                >
                    <Input
                        id="agent-name"
                        name="name"
                        defaultValue={defaultName}
                        required
                        autoFocus
                    />
                </DialogFormField>
            </div>
        </div>
    );
}
