import { Link } from '@inertiajs/react';
import { MessageCircle } from 'lucide-react';
import { todoChipClass } from '@/components/todos/todo-chip-class';
import type { TTodoChipVariant } from '@/components/todos/todo-chip-class';
import { show as showConversation } from '@/routes/inbox';

export interface ITodoMessageLinkProps {
    message: App.Actions.Todo.Data.TodoMessageSummaryData;
    variant?: TTodoChipVariant;
}

/**
 * Opens the message a todo was made from, scrolled to and highlighted. The
 * quiet variant names only who it is from.
 */
export function TodoMessageLink({
    message,
    variant = 'chip',
}: ITodoMessageLinkProps) {
    return (
        <Link
            href={showConversation(message.conversation_public_id, {
                query: { message: message.public_id },
            })}
            className={todoChipClass(variant)}
        >
            <MessageCircle className="size-3 shrink-0" aria-hidden />
            <span className="truncate">
                From {message.label}
                {variant === 'chip' ? `: ${message.body_excerpt}` : null}
            </span>
        </Link>
    );
}
