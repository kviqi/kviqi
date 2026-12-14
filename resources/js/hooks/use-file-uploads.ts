import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { useUploadFile } from '@/hooks/use-upload-file';
import { formatFileSize } from '@/lib/project-files';
import type { TProjectFileData } from '@/lib/project-files';

export interface IFileUpload {
    id: number;
    name: string;
    size: string;
    /** 0–100 while it goes up. */
    percent: number;
    /** Why it failed, when it did. */
    error: string | null;
}

export interface IFileUploadCallbacks {
    onUploaded?(file: TProjectFileData): void;
    onError?(file: File, message: string): void;
}

export interface IUseFileUploadsReturn {
    uploads: IFileUpload[];
    isUploading: boolean;
    /** The workspace's upload limit, in MB. */
    maxSizeMb: number;
    upload(files: File[], callbacks?: IFileUploadCallbacks): Promise<void>;
    dismiss(id: number): void;
}

let nextUploadId = 1;

/**
 * Uploads files to `url` one after another, with each one's progress. A
 * finished one drops off the list and goes to `onUploaded`; a failed one,
 * such as one over the size limit, stays with its reason until dismissed.
 */
export function useFileUploads(
    url: string,
    onUploaded: (file: TProjectFileData) => void,
): IUseFileUploadsReturn {
    const { maxSizeMb, uploadFile } = useUploadFile();
    const [uploads, setUploads] = useState<IFileUpload[]>([]);
    const onUploadedRef = useRef(onUploaded);

    useEffect(() => {
        onUploadedRef.current = onUploaded;
    });

    const patch = useCallback(
        (id: number, changes: Partial<IFileUpload>): void =>
            setUploads((current) =>
                current.map((item) =>
                    item.id === id ? { ...item, ...changes } : item,
                ),
            ),
        [],
    );

    const upload = useCallback(
        async (
            files: File[],
            callbacks?: IFileUploadCallbacks,
        ): Promise<void> => {
            const queued = files.map((file) => ({
                file,
                item: {
                    id: nextUploadId++,
                    name: file.name,
                    size: formatFileSize(file.size),
                    percent: 0,
                    error: null,
                },
            }));

            setUploads((current) => [
                ...current,
                ...queued.map(({ item }) => item),
            ]);

            for (const { file, item } of queued) {
                try {
                    const uploaded = await uploadFile(url, file, (percent) =>
                        patch(item.id, { percent }),
                    );
                    setUploads((current) =>
                        current.filter((each) => each.id !== item.id),
                    );
                    onUploadedRef.current(uploaded);
                    callbacks?.onUploaded?.(uploaded);
                } catch (error) {
                    const message =
                        error instanceof Error
                            ? error.message
                            : 'Could not upload it';
                    patch(item.id, { error: message });
                    callbacks?.onError?.(file, message);
                }
            }
        },
        [patch, uploadFile, url],
    );

    const dismiss = useCallback(
        (id: number): void =>
            setUploads((current) => current.filter((item) => item.id !== id)),
        [],
    );

    return useMemo(
        () => ({
            uploads,
            isUploading: uploads.some((item) => item.error === null),
            maxSizeMb,
            upload,
            dismiss,
        }),
        [dismiss, maxSizeMb, upload, uploads],
    );
}
