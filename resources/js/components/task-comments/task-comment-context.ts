import { createContext, useContext } from 'react';
import type { TContainerMemberData } from '@/components/containers/types';
import type { TReactionEmoji } from '@/lib/reactions';
import type { TTaskCommentData } from '@/lib/task-comment-helpers';

export interface ITaskCommentBodyPayload {
    body: string;
    mentioned_user_emails: string[] | null;
}

/** What every comment in a task's conversation can do, shared by its rows. */
export interface ITaskCommentContext {
    members: TContainerMemberData[];
    currentUserEmail: string | null;
    /** The comment being saved, deleted or reacted to. */
    busyId: string | null;
    isCreating: boolean;
    reply(
        parentPublicId: string,
        payload: ITaskCommentBodyPayload,
    ): Promise<boolean>;
    update(
        commentPublicId: string,
        payload: ITaskCommentBodyPayload,
    ): Promise<boolean>;
    toggleReaction(commentPublicId: string, emoji: TReactionEmoji): void;
    addTodo(comment: TTaskCommentData): void;
    requestDelete(comment: TTaskCommentData): void;
}

export const TaskCommentContext = createContext<ITaskCommentContext | null>(
    null,
);

export function useTaskCommentContext(): ITaskCommentContext {
    const context = useContext(TaskCommentContext);

    if (context === null) {
        throw new Error('Comments must be inside a task conversation.');
    }

    return context;
}
