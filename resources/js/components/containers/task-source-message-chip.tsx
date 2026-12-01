import { Link, usePage } from '@inertiajs/react';
import { MessageSquare } from 'lucide-react';
import { channelHeading } from '@/lib/conversation-helpers';
import { show as showConversation } from '@/routes/inbox';

export interface ITaskSourceMessageChipProps {
    taskPublicId: string;
}

interface ITaskPageProps {
    task?: App.Actions.Task.Data.TaskData;
    [key: string]: unknown;
}

function chipLabel(
    source: App.Actions.Task.Data.TaskSourceMessageData,
): string {
    if (source.conversation_kind === 'channel') {
        return source.conversation_title
            ? `From a channel: ${channelHeading(source.conversation_title)}`
            : 'From a channel';
    }

    if (source.conversation_kind !== 'chat') {
        return 'From a direct message';
    }

    return source.conversation_title
        ? `From a chat: ${source.conversation_title}`
        : 'From a chat';
}

/**
 * "From a chat" on a task made from a message, linking to that message in
 * Messages. Only the task page's own task carries its source, and only for
 * people in that conversation, so elsewhere this shows nothing.
 */
export function TaskSourceMessageChip({
    taskPublicId,
}: ITaskSourceMessageChipProps) {
    const { task } = usePage<ITaskPageProps>().props;
    const source =
        task?.public_id === taskPublicId ? task.source_message : null;

    if (!source) {
        return null;
    }

    return (
        <Link
            href={showConversation(source.conversation_public_id, {
                query: { message: source.message_public_id },
            })}
            className="inline-flex h-7 max-w-full items-center gap-1.5 rounded-[7px] border border-border px-2.5 text-[13px] text-foreground/80 transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <MessageSquare className="size-[13px] shrink-0" aria-hidden />
            <span className="truncate">{chipLabel(source)}</span>
        </Link>
    );
}
