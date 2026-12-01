import { useHttp } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import { toast } from 'sonner';
import { useThrottledCallback } from '@/hooks/use-throttled-callback';
import { countTaskComments } from '@/lib/task-comment-helpers';
import type { TTaskCommentData } from '@/lib/task-comment-helpers';
import { isChangeAbout, onWorkspaceChange } from '@/lib/workspace-realtime';
import { index as commentsIndex } from '@/routes/tasks/comments';

/** The least time between two refetches that realtime events cause. */
const REALTIME_REFETCH_WAIT_MS = 2500;

export interface IUseTaskCommentsReturn {
    comments: TTaskCommentData[];
    commentsCount: number;
    isLoading: boolean;
    refetch(): Promise<void>;
}

export function useTaskComments(
    taskPublicId: string,
    initialCount: number,
): IUseTaskCommentsReturn {
    const { submit } = useHttp<Record<string, never>, TTaskCommentData[]>({});
    const [comments, setComments] = useState<TTaskCommentData[]>([]);
    const [fetchedCount, setFetchedCount] = useState<number | null>(null);
    const [isLoading, setIsLoading] = useState(false);
    const commentsCount = fetchedCount ?? initialCount;

    const refetch = useCallback(async (): Promise<void> => {
        setIsLoading(true);

        try {
            const response = await submit(
                commentsIndex({ task: taskPublicId }),
            );
            const nextComments = Array.isArray(response) ? response : [];

            setComments(nextComments);
            setFetchedCount(countTaskComments(nextComments));
        } catch {
            setComments([]);
            toast.error('Could not load comments');
        } finally {
            setIsLoading(false);
        }
    }, [submit, taskPublicId]);

    const refetchForRealtime = useThrottledCallback(
        () => void refetch(),
        REALTIME_REFETCH_WAIT_MS,
    );

    useEffect(() => {
        const timeoutId = window.setTimeout(() => {
            void refetch();
        }, 0);

        return () => {
            window.clearTimeout(timeoutId);
        };
    }, [refetch]);

    useEffect(() => {
        // Comments change across the whole stack; only this task's ones matter.
        const stopListeningToComments = onWorkspaceChange(
            'comment',
            (payload) => {
                if (isChangeAbout(payload, taskPublicId)) {
                    refetchForRealtime();
                }
            },
        );
        // An agent's new name or picture shows on its comments.
        const stopListeningToAgentIdentity = onWorkspaceChange(
            'agent_identity',
            refetchForRealtime,
        );

        return () => {
            stopListeningToComments();
            stopListeningToAgentIdentity();
        };
    }, [refetchForRealtime, taskPublicId]);

    return {
        comments,
        commentsCount,
        isLoading,
        refetch,
    };
}
