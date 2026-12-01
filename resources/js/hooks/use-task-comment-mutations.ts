import { useHttp } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import type { TReactionEmoji } from '@/lib/reactions';
import type { TTaskCommentData } from '@/lib/task-comment-helpers';
import {
    destroy as destroyComment,
    update as updateComment,
} from '@/routes/comments';
import { store as storeReaction } from '@/routes/comments/reactions';
import { store as storeComment } from '@/routes/tasks/comments';

export type TCreateTaskCommentPayload = {
    body: string;
    parent_public_id: string | null;
    mentioned_user_emails: string[] | null;
};

export type TUpdateTaskCommentPayload = {
    body: string;
    mentioned_user_emails: string[] | null;
};

export interface IUseTaskCommentMutationsOptions {
    taskPublicId: string;
    onMutated(): void;
}

export interface IUseTaskCommentMutationsReturn {
    busyId: string | null;
    isCreating: boolean;
    createErrors: Record<string, string>;
    clearCreateErrors(): void;
    /** Posts a comment; resolves with it, or null when it failed. */
    createComment(
        payload: TCreateTaskCommentPayload,
    ): Promise<TTaskCommentData | null>;
    updateCommentBody(
        commentPublicId: string,
        payload: TUpdateTaskCommentPayload,
    ): Promise<boolean>;
    deleteComment(commentPublicId: string): Promise<boolean>;
    toggleReaction(
        commentPublicId: string,
        emoji: TReactionEmoji,
    ): Promise<boolean>;
}

export function useTaskCommentMutations({
    taskPublicId,
    onMutated,
}: IUseTaskCommentMutationsOptions): IUseTaskCommentMutationsReturn {
    const [busyId, setBusyId] = useState<string | null>(null);
    const createHttp = useHttp<TCreateTaskCommentPayload, TTaskCommentData>({
        body: '',
        parent_public_id: null,
        mentioned_user_emails: null,
    });
    const updateHttp = useHttp<TUpdateTaskCommentPayload, TTaskCommentData>({
        body: '',
        mentioned_user_emails: null,
    });
    const deleteHttp = useHttp<Record<string, never>>({});
    const reactHttp = useHttp<{ emoji: TReactionEmoji }, TTaskCommentData>({
        emoji: 'thumbs_up',
    });

    const createComment = async (
        payload: TCreateTaskCommentPayload,
    ): Promise<TTaskCommentData | null> => {
        createHttp.clearErrors();
        createHttp.transform(() => payload);

        try {
            const result = await createHttp.post(
                storeComment.url({ task: taskPublicId }),
            );

            if (result) {
                toast.success('Comment posted');
                onMutated();

                return result;
            }

            toast.error('Could not post comment');

            return null;
        } catch {
            toast.error('Could not post comment');

            return null;
        }
    };

    const updateCommentBody = async (
        commentPublicId: string,
        payload: TUpdateTaskCommentPayload,
    ): Promise<boolean> => {
        setBusyId(commentPublicId);
        updateHttp.transform(() => payload);

        try {
            const result = await updateHttp.put(
                updateComment.url({ comment: commentPublicId }),
            );

            if (result) {
                toast.success('Comment updated');
                onMutated();

                return true;
            }

            toast.error('Could not update comment');

            return false;
        } catch {
            toast.error('Could not update comment');

            return false;
        } finally {
            setBusyId(null);
        }
    };

    const deleteComment = async (commentPublicId: string): Promise<boolean> => {
        setBusyId(commentPublicId);

        try {
            await deleteHttp.delete(
                destroyComment.url({ comment: commentPublicId }),
            );
            toast.success('Comment deleted');
            onMutated();

            return true;
        } catch {
            toast.error('Could not delete comment');

            return false;
        } finally {
            setBusyId(null);
        }
    };

    const toggleReaction = async (
        commentPublicId: string,
        emoji: TReactionEmoji,
    ): Promise<boolean> => {
        setBusyId(commentPublicId);
        reactHttp.transform(() => ({ emoji }));

        try {
            const result = await reactHttp.post(
                storeReaction.url({ comment: commentPublicId }),
            );

            if (result) {
                onMutated();

                return true;
            }

            toast.error('Could not update reaction');

            return false;
        } catch {
            toast.error('Could not update reaction');

            return false;
        } finally {
            setBusyId(null);
        }
    };

    return {
        busyId,
        isCreating: createHttp.processing,
        createErrors: createHttp.errors as Record<string, string>,
        clearCreateErrors: () => createHttp.clearErrors(),
        createComment,
        updateCommentBody,
        deleteComment,
        toggleReaction,
    };
}
