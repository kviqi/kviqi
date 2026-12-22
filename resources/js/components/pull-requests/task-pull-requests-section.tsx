import { useState } from 'react';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { TaskSheetSectionHeading } from '@/components/containers/task-sheet-section-heading';
import InputError from '@/components/input-error';
import { PullRequestAttachField } from '@/components/pull-requests/pull-request-attach-field';
import { PullRequestRow } from '@/components/pull-requests/pull-request-row';
import { Skeleton } from '@/components/ui/skeleton';
import { useTaskPullRequests } from '@/hooks/use-task-pull-requests';
import type { TTaskPullRequestData } from '@/hooks/use-task-pull-requests';

export interface ITaskPullRequestsSectionProps {
    taskPublicId: string;
}

export function TaskPullRequestsSection({
    taskPublicId,
}: ITaskPullRequestsSectionProps) {
    const {
        pullRequests,
        isLoading,
        hasLoadError,
        url,
        urlError,
        isAttaching,
        detachingId,
        requestingReviewId,
        setUrl,
        attach,
        detach,
        requestGreptileReview,
    } = useTaskPullRequests(taskPublicId);
    const [detaching, setDetaching] = useState<TTaskPullRequestData | null>(
        null,
    );
    const inputId = `pull-request-url-${taskPublicId}`;

    const handleAttach = (): void => {
        if (url.trim() !== '' && !isAttaching) {
            void attach();
        }
    };

    const handleConfirmDetach = async (): Promise<void> => {
        if (detaching && (await detach(detaching.public_id))) {
            setDetaching(null);
        }
    };

    return (
        <section aria-labelledby={`${inputId}-heading`}>
            <div className="mb-1.5 flex items-center gap-2">
                <TaskSheetSectionHeading id={`${inputId}-heading`}>
                    Pull requests
                </TaskSheetSectionHeading>
                {!isLoading && pullRequests.length > 0 ? (
                    <span className="text-[12.5px] text-muted-foreground">
                        {pullRequests.length}
                    </span>
                ) : null}
            </div>

            {isLoading ? (
                <div className="space-y-2 rounded-[10px] border border-border p-3">
                    <Skeleton className="h-5 w-3/4" />
                    <Skeleton className="h-4 w-1/2" />
                </div>
            ) : null}

            {hasLoadError ? (
                <p role="alert" className="mb-2 text-[13px] text-destructive">
                    Could not load pull requests. They load again when this task
                    changes or is reopened.
                </p>
            ) : null}

            {!isLoading && !hasLoadError && pullRequests.length === 0 ? (
                <p className="mb-2 text-[13px] text-muted-foreground">
                    No pull requests yet. Paste a GitHub pull request link below
                    to follow it here.
                </p>
            ) : null}

            {pullRequests.length > 0 ? (
                <ul className="mb-2 space-y-2">
                    {pullRequests.map((pullRequest) => (
                        <PullRequestRow
                            key={pullRequest.public_id}
                            pullRequest={pullRequest}
                            isDetaching={detachingId === pullRequest.public_id}
                            isRequestingReview={
                                requestingReviewId === pullRequest.public_id
                            }
                            onDetach={setDetaching}
                            onRequestReview={(pullRequest) =>
                                void requestGreptileReview(
                                    pullRequest.public_id,
                                )
                            }
                        />
                    ))}
                </ul>
            ) : null}

            <PullRequestAttachField
                inputId={inputId}
                url={url}
                error={urlError}
                isAttaching={isAttaching}
                onUrlChange={setUrl}
                onAttach={handleAttach}
            />
            <InputError
                id={`${inputId}-error`}
                message={urlError}
                className="mt-1.5"
            />

            <ConfirmDestructiveDialog
                open={detaching !== null}
                title="Detach this pull request?"
                description="It is removed from this task only. The pull request itself stays on GitHub."
                confirmLabel="Detach"
                isProcessing={detachingId !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setDetaching(null);
                    }
                }}
                onConfirm={() => void handleConfirmDetach()}
            />
        </section>
    );
}
