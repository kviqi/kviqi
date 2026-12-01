import { Bot, MessageSquarePlus } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type {
    TTaskComposerMode,
    TTaskConversationFilter,
} from '@/lib/task-conversation';

const COPY: Record<
    TTaskConversationFilter,
    { title: string; text: string; mode: TTaskComposerMode }
> = {
    all: {
        title: 'No conversation yet',
        text: 'Comment, mention someone with @, or ask an agent to work on this task.',
        mode: 'comment',
    },
    comments: {
        title: 'No comments yet',
        text: 'Start the conversation on this task. Mentions and replies keep it focused.',
        mode: 'comment',
    },
    runs: {
        title: 'No agent runs yet',
        text: 'Ask one of your agents to do something on this task. Its answer shows here.',
        mode: 'agent',
    },
};

export interface ITaskConversationEmptyStateProps {
    filter: TTaskConversationFilter;
    onStart(mode: TTaskComposerMode): void;
}

/** What to do when a task's conversation, or the filtered part, is empty. */
export function TaskConversationEmptyState({
    filter,
    onStart,
}: ITaskConversationEmptyStateProps) {
    const copy = COPY[filter];
    const Icon = copy.mode === 'agent' ? Bot : MessageSquarePlus;

    return (
        <div className="mx-4 my-6 rounded-[10px] border border-dashed border-border px-6 py-8 text-center sm:mx-5">
            <p className="text-sm font-semibold text-foreground">
                {copy.title}
            </p>
            <p className="mx-auto mt-1.5 max-w-xs text-sm text-muted-foreground">
                {copy.text}
            </p>
            <Button
                className="mt-4 pointer-coarse:h-11"
                size="sm"
                variant="outline"
                type="button"
                onClick={() => onStart(copy.mode)}
            >
                <Icon className="size-4" aria-hidden />
                {copy.mode === 'agent' ? 'Ask an agent' : 'Write a comment'}
            </Button>
        </div>
    );
}
