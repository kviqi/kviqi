import { useHttp } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import { toast } from 'sonner';
import { onWorkspaceChange } from '@/lib/workspace-realtime';
import {
    destroy as destroyPullRequest,
    greptileReview as requestGreptileReviewRoute,
    index as pullRequestsIndex,
    store as storePullRequest,
} from '@/routes/tasks/pull-requests';

export type TTaskPullRequestData =
    App.Actions.PullRequest.Data.TaskPullRequestData;

type TAttachPullRequestPayload =
    App.Actions.PullRequest.Data.AttachPullRequestData;

export interface IUseTaskPullRequestsReturn {
    pullRequests: TTaskPullRequestData[];
    isLoading: boolean;
    hasLoadError: boolean;
    url: string;
    urlError: string | undefined;
    isAttaching: boolean;
    detachingId: string | null;
    requestingReviewId: string | null;
    setUrl(url: string): void;
    attach(): Promise<void>;
    detach(pullRequestPublicId: string): Promise<boolean>;
    requestGreptileReview(pullRequestPublicId: string): Promise<void>;
}

function notifyAttachFailed(): void {
    toast.error('Could not attach the pull request');
}

/**
 * A task's pull requests. The list returns stored rows at once; the server
 * refreshes stale statuses in the background and broadcasts a
 * `task_pull_requests` change, which loads the list again. Failed loads show
 * inline, not as toasts. Render the caller with `key={taskPublicId}` so a new
 * task starts from an empty list.
 */
export function useTaskPullRequests(
    taskPublicId: string,
): IUseTaskPullRequestsReturn {
    const { submit } = useHttp<Record<string, never>, TTaskPullRequestData[]>(
        {},
    );
    const attachHttp = useHttp<TAttachPullRequestPayload, TTaskPullRequestData>(
        { url: '' },
    );
    const detachHttp = useHttp<Record<string, never>>({});
    const reviewHttp = useHttp<Record<string, never>, TTaskPullRequestData>({});
    const [pullRequests, setPullRequests] = useState<
        TTaskPullRequestData[] | null
    >(null);
    const [hasLoadError, setHasLoadError] = useState(false);
    const [detachingId, setDetachingId] = useState<string | null>(null);
    const [requestingReviewId, setRequestingReviewId] = useState<string | null>(
        null,
    );

    const refetch = useCallback(async (): Promise<void> => {
        try {
            const response = await submit(
                pullRequestsIndex({ task: taskPublicId }),
            );

            setPullRequests(Array.isArray(response) ? response : []);
            setHasLoadError(false);
        } catch {
            setPullRequests((current) => current ?? []);
            setHasLoadError(true);
        }
    }, [submit, taskPublicId]);

    useEffect(() => {
        const timeoutId = window.setTimeout(() => {
            void refetch();
        }, 0);

        return () => {
            window.clearTimeout(timeoutId);
        };
    }, [refetch]);

    useEffect(() => {
        return onWorkspaceChange('task_pull_requests', (payload) => {
            if (payload.public_id === taskPublicId) {
                void refetch();
            }
        });
    }, [refetch, taskPublicId]);

    const attach = async (): Promise<void> => {
        try {
            const attached = await attachHttp.post(
                storePullRequest.url({ task: taskPublicId }),
                {
                    onHttpException: notifyAttachFailed,
                    onNetworkError: notifyAttachFailed,
                },
            );
            setPullRequests((current) => [
                ...(current ?? []).filter(
                    (pullRequest) =>
                        pullRequest.public_id !== attached.public_id,
                ),
                attached,
            ]);
            attachHttp.setData('url', '');
            toast.success('Pull request attached');
        } catch {
            // Validation errors show inline; other failures were toasted.
        }
    };

    const detach = async (pullRequestPublicId: string): Promise<boolean> => {
        setDetachingId(pullRequestPublicId);

        try {
            await detachHttp.delete(
                destroyPullRequest.url({
                    task: taskPublicId,
                    pullRequest: pullRequestPublicId,
                }),
            );
            setPullRequests(
                (current) =>
                    current?.filter(
                        (pullRequest) =>
                            pullRequest.public_id !== pullRequestPublicId,
                    ) ?? null,
            );
            toast.success('Pull request detached');

            return true;
        } catch {
            toast.error('Could not detach the pull request');

            return false;
        } finally {
            setDetachingId(null);
        }
    };

    const requestGreptileReview = async (
        pullRequestPublicId: string,
    ): Promise<void> => {
        setRequestingReviewId(pullRequestPublicId);
        let refusal: string | undefined;

        try {
            const updated = await reviewHttp.post(
                requestGreptileReviewRoute.url({
                    task: taskPublicId,
                    pullRequest: pullRequestPublicId,
                }),
                {
                    onError: (errors) => {
                        refusal = errors.pull_request;
                    },
                },
            );
            setPullRequests(
                (current) =>
                    current?.map((pullRequest) =>
                        pullRequest.public_id === updated.public_id
                            ? updated
                            : pullRequest,
                    ) ?? null,
            );
            toast.success('Greptile is reviewing the pull request');
        } catch {
            toast.error(refusal ?? 'Could not ask Greptile for a review');
        } finally {
            setRequestingReviewId(null);
        }
    };

    return {
        pullRequests: pullRequests ?? [],
        isLoading: pullRequests === null,
        hasLoadError,
        url: attachHttp.data.url,
        urlError: attachHttp.errors.url,
        isAttaching: attachHttp.processing,
        detachingId,
        requestingReviewId,
        setUrl: (url) => attachHttp.setData('url', url),
        attach,
        detach,
        requestGreptileReview,
    };
}
