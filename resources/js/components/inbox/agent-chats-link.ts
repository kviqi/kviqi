import type { TConversationData } from '@/lib/conversation-helpers';
import { tasks as containerTasks } from '@/routes/containers';
import { show as projectAsk } from '@/routes/containers/ask';
import { show as showConversation } from '@/routes/inbox';

/**
 * Where a chat with an agent opens: a project's chat in the project's Ask
 * tab, a sprint's or list's beside its tasks, and any other chat (or one in a
 * container you can no longer see) in Chat.
 */
export function agentChatHref(chat: TConversationData): string {
    const container = chat.container;

    if (container === null || container.is_hidden) {
        return showConversation.url(chat.public_id);
    }

    const options = { query: { chat: chat.public_id } };

    return container.type === 'project'
        ? projectAsk.url(container.public_id, options)
        : containerTasks.url(container.public_id, options);
}
