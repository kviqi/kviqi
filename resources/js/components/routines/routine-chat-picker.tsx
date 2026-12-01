import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    conversationNoun,
    conversationTitle,
} from '@/lib/conversation-helpers';

type TConversationData = App.Actions.Conversation.Data.ConversationData;

export interface IRoutineChatPickerProps {
    conversations: TConversationData[];
    /** The picked conversation's public id. */
    value: string | null;
    onChange(value: string): void;
}

/** Picks the chat, channel or direct conversation a routine answers in. */
export function RoutineChatPicker({
    conversations,
    value,
    onChange,
}: IRoutineChatPickerProps) {
    return (
        <Select value={value ?? ''} onValueChange={onChange}>
            <SelectTrigger
                aria-label="Chat"
                className="h-11 w-full rounded-lg text-[14.5px] sm:h-[38px]"
            >
                <SelectValue placeholder="Pick a chat or channel" />
            </SelectTrigger>
            <SelectContent>
                {conversations.map((conversation) => (
                    <SelectItem
                        key={conversation.public_id}
                        value={conversation.public_id}
                    >
                        {conversationTitle(conversation)}
                        <span className="text-muted-foreground">
                            {conversationNoun(conversation)}
                        </span>
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
