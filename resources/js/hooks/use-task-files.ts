import { useHttp } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import type { TProjectFileData } from '@/lib/project-files';
import { onWorkspaceChange } from '@/lib/workspace-realtime';
import { attach as attachFile } from '@/routes/files';
import { index as taskFilesIndex } from '@/routes/tasks/files';

type TAttachPayload = App.Actions.ProjectFile.Data.AttachProjectFileData;

export interface IUseTaskFilesReturn {
    /** The files on the task itself, oldest first. */
    taskFiles: TProjectFileData[];
    /** The files on each comment, by the comment's public id. */
    filesByComment: Map<string, TProjectFileData[]>;
    isLoading: boolean;
    refetch(): Promise<void>;
    /** Shows a file this tab just uploaded or changed, without loading the list again. */
    put(file: TProjectFileData): void;
    /** Puts a file on the task onto one of its comments. */
    attachToComment(
        filePublicId: string,
        commentPublicId: string,
    ): Promise<void>;
}

/**
 * A task's files and its comments' files. They load again when a file on
 * this task changes elsewhere; this tab's own uploads and attachments come
 * back from their requests, since its own changes are not broadcast to it.
 */
export function useTaskFiles(taskPublicId: string): IUseTaskFilesReturn {
    const { submit } = useHttp<Record<string, never>, TProjectFileData[]>({});
    const attachHttp = useHttp<TAttachPayload, TProjectFileData>({
        task_public_id: null,
        comment_public_id: null,
    });
    const attachRef = useRef(attachHttp);
    const [files, setFiles] = useState<TProjectFileData[] | null>(null);

    useEffect(() => {
        attachRef.current = attachHttp;
    });

    const refetch = useCallback(async (): Promise<void> => {
        try {
            const response = await submit(
                taskFilesIndex({ task: taskPublicId }),
            );
            setFiles(Array.isArray(response) ? response : []);
        } catch {
            setFiles((current) => current ?? []);
        }
    }, [submit, taskPublicId]);

    useEffect(() => {
        const timeoutId = window.setTimeout(() => void refetch(), 0);

        return () => window.clearTimeout(timeoutId);
    }, [refetch]);

    useEffect(
        () =>
            onWorkspaceChange('project_file', (payload) => {
                if (payload.task_public_id === taskPublicId) {
                    void refetch();
                }
            }),
        [refetch, taskPublicId],
    );

    const put = useCallback(
        (file: TProjectFileData): void =>
            setFiles((current) => [
                ...(current ?? []).filter(
                    (each) => each.public_id !== file.public_id,
                ),
                file,
            ]),
        [],
    );

    const attachToComment = useCallback(
        async (
            filePublicId: string,
            commentPublicId: string,
        ): Promise<void> => {
            const request = attachRef.current;

            request.transform(() => ({
                task_public_id: taskPublicId,
                comment_public_id: commentPublicId,
            }));
            put(await request.put(attachFile.url(filePublicId)));
        },
        [put, taskPublicId],
    );

    const filesByComment = useMemo(() => {
        const byComment = new Map<string, TProjectFileData[]>();

        (files ?? []).forEach((file) => {
            if (file.comment_public_id !== null) {
                byComment.set(file.comment_public_id, [
                    ...(byComment.get(file.comment_public_id) ?? []),
                    file,
                ]);
            }
        });

        return byComment;
    }, [files]);

    return useMemo(
        () => ({
            taskFiles: (files ?? []).filter(
                (file) => file.comment_public_id === null,
            ),
            filesByComment,
            isLoading: files === null,
            refetch,
            put,
            attachToComment,
        }),
        [attachToComment, files, filesByComment, put, refetch],
    );
}
