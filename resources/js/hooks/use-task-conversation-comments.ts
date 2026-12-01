import { useEffect, useMemo, useRef, useState } from 'react';
import type { TContainerMemberData } from '@/components/containers/types';
import type {
    ITaskCommentBodyPayload,
    ITaskCommentContext,
} from '@/components/task-comments/task-comment-context';
import { useTaskCommentMutations } from '@/hooks/use-task-comment-mutations';
import { useTaskComments } from '@/hooks/use-task-comments';
import type { TTaskCommentData } from '@/lib/task-comment-helpers';

export interface IUseTaskConversationCommentsReturn {
    comments: TTaskCommentData[];
    commentsCount: number;
    isLoading: boolean;
    isCreating: boolean;
    createErrors: Record<string, string>;
    /** What each comment row can do, for the comment context. */
    actions: ITaskCommentContext;
    /** Posts a comment on the task; resolves with it, or null when it failed. */
    createRoot(
        payload: ITaskCommentBodyPayload,
    ): Promise<TTaskCommentData | null>;
    deleteTarget: TTaskCommentData | null;
    todoTarget: TTaskCommentData | null;
    isDeleting: boolean;
    setDeleteTarget(comment: TTaskCommentData | null): void;
    setTodoTarget(comment: TTaskCommentData | null): void;
    confirmDelete(): void;
}

/**
 * A task's comments, kept live, with everything the conversation does to
 * them: write, reply, edit, react, delete after asking, and make a todo.
 */
export function useTaskConversationComments(
    taskPublicId: string,
    members: TContainerMemberData[],
    currentUserEmail: string | null,
    initialCommentsCount: number,
): IUseTaskConversationCommentsReturn {
    const [deleteTarget, setDeleteTarget] = useState<TTaskCommentData | null>(
        null,
    );
    const [todoTarget, setTodoTarget] = useState<TTaskCommentData | null>(null);
    const { comments, commentsCount, isLoading, refetch } = useTaskComments(
        taskPublicId,
        initialCommentsCount,
    );
    const mutations = useTaskCommentMutations({
        taskPublicId,
        onMutated: () => void refetch(),
    });
    const { busyId, isCreating } = mutations;
    // The latest mutations, so `actions` changes only with what rows show.
    const mutationsRef = useRef(mutations);

    useEffect(() => {
        mutationsRef.current = mutations;
    });

    const actions = useMemo<ITaskCommentContext>(
        () => ({
            members,
            currentUserEmail,
            busyId,
            isCreating,
            reply: (parentPublicId, payload) =>
                mutationsRef.current
                    .createComment({
                        ...payload,
                        parent_public_id: parentPublicId,
                    })
                    .then((created) => created !== null),
            update: (commentPublicId, payload) =>
                mutationsRef.current.updateCommentBody(
                    commentPublicId,
                    payload,
                ),
            toggleReaction: (commentPublicId, emoji) =>
                void mutationsRef.current.toggleReaction(
                    commentPublicId,
                    emoji,
                ),
            addTodo: setTodoTarget,
            requestDelete: setDeleteTarget,
        }),
        [busyId, currentUserEmail, isCreating, members],
    );

    const confirmDelete = (): void => {
        if (deleteTarget === null) {
            return;
        }

        void mutations.deleteComment(deleteTarget.public_id).then((success) => {
            if (success) {
                setDeleteTarget(null);
            }
        });
    };

    return {
        comments,
        commentsCount,
        isLoading: isLoading && comments.length === 0,
        isCreating: mutations.isCreating,
        createErrors: mutations.createErrors,
        actions,
        createRoot: (payload) =>
            mutations.createComment({ ...payload, parent_public_id: null }),
        deleteTarget,
        todoTarget,
        isDeleting:
            mutations.busyId !== null &&
            deleteTarget?.public_id === mutations.busyId,
        setDeleteTarget,
        setTodoTarget,
        confirmDelete,
    };
}
