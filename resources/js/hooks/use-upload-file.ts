import { useHttp, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef } from 'react';
import { isOverFileLimit, overFileLimitText } from '@/lib/project-files';
import type { TProjectFileData } from '@/lib/project-files';

type TUploadPayload = { file: File | null };

/** Sends one file to a JSON upload endpoint, reporting its progress in percent. */
export type TUploadFile = (
    url: string,
    file: File,
    onProgress?: (percent: number) => void,
) => Promise<TProjectFileData>;

export interface IUseUploadFileReturn {
    /** The workspace's upload limit, in MB. */
    maxSizeMb: number;
    /** Resolves with the uploaded file, or rejects with what to tell the person. */
    uploadFile: TUploadFile;
}

/**
 * The one way the screens upload a file: checked against the workspace's
 * size limit, then sent to an endpoint that answers with the file. The
 * function stays the same between renders.
 */
export function useUploadFile(): IUseUploadFileReturn {
    const maxSizeMb = usePage().props.files_max_size_mb;
    const http = useHttp<TUploadPayload, TProjectFileData>({ file: null });
    const httpRef = useRef(http);

    useEffect(() => {
        httpRef.current = http;
    });

    const uploadFile = useCallback<TUploadFile>(
        async (url, file, onProgress) => {
            if (isOverFileLimit(file, maxSizeMb)) {
                throw new Error(overFileLimitText(maxSizeMb));
            }

            const request = httpRef.current;
            let failure = 'Could not upload it';

            request.transform(() => ({ file }));

            try {
                return await request.post(url, {
                    onProgress: (progress) =>
                        onProgress?.(progress.percentage ?? 0),
                    onError: (errors) => {
                        failure = errors.file ?? failure;
                    },
                    onNetworkError: () => {
                        failure = 'Could not upload it. Check your connection.';
                    },
                });
            } catch {
                throw new Error(failure);
            }
        },
        [maxSizeMb],
    );

    return { maxSizeMb, uploadFile };
}
