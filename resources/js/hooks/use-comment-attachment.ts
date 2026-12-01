import { useState } from 'react';
import { toast } from 'sonner';
import { useTaskFilesActions } from '@/components/project-files/task-files-context';
import type { ITaskCommentBodyPayload } from '@/components/task-comments/task-comment-context';
import { useUploadFile } from '@/hooks/use-upload-file';
import { isOverFileLimit, overFileLimitText } from '@/lib/project-files';
import type { TProjectFileData } from '@/lib/project-files';
import type { TTaskCommentData } from '@/lib/task-comment-helpers';
import { store as storeTaskFile } from '@/routes/tasks/files';

export interface IUseCommentAttachmentReturn {
    /** Whether files can go with comments here: only in a task sheet. */
    isAvailable: boolean;
    file: File | null;
    /** Picks a file, or clears it; one over the size limit is refused with a toast. */
    setFile(file: File | null): void;
    isUploading: boolean;
    /** Uploads the file first, then posts the comment, then puts the file on it. */
    create(payload: ITaskCommentBodyPayload): Promise<boolean>;
}

/**
 * A file sent with a new comment, in an order that loses nothing: the file
 * goes up onto the task first, so agents tagged in the comment can read it.
 * If it fails, nothing is posted and the text and file stay. Only then is the
 * comment posted and the file moved onto it.
 */
export function useCommentAttachment(
    taskPublicId: string,
    createRoot: (
        payload: ITaskCommentBodyPayload,
    ) => Promise<TTaskCommentData | null>,
): IUseCommentAttachmentReturn {
    const actions = useTaskFilesActions();
    const { maxSizeMb, uploadFile } = useUploadFile();
    const [file, setPickedFile] = useState<File | null>(null);
    // Kept across a failed post, so sending again doesn't upload it twice.
    const [uploaded, setUploaded] = useState<TProjectFileData | null>(null);
    const [isUploading, setIsUploading] = useState(false);

    const setFile = (next: File | null): void => {
        if (next !== null && isOverFileLimit(next, maxSizeMb)) {
            toast.error(`${next.name}: ${overFileLimitText(maxSizeMb)}`);

            return;
        }

        setPickedFile(next);
        setUploaded(null);
    };

    const upload = async (picked: File): Promise<TProjectFileData | null> => {
        if (uploaded !== null) {
            return uploaded;
        }

        setIsUploading(true);

        try {
            const sent = await uploadFile(
                storeTaskFile.url({ task: taskPublicId }),
                picked,
            );
            setUploaded(sent);
            actions?.put(sent);

            return sent;
        } catch (error) {
            toast.error(
                error instanceof Error ? error.message : 'Could not upload it',
            );

            return null;
        } finally {
            setIsUploading(false);
        }
    };

    const create = async (
        payload: ITaskCommentBodyPayload,
    ): Promise<boolean> => {
        const sent = file === null ? null : await upload(file);

        if (file !== null && sent === null) {
            return false;
        }

        const created = await createRoot(payload);

        if (created === null) {
            return false;
        }

        if (sent !== null && actions !== null) {
            await actions
                .attachToComment(sent.public_id, created.public_id)
                .catch(() =>
                    toast.error(
                        `${sent.name} is on the task, but not under the comment`,
                    ),
                );
        }

        setPickedFile(null);
        setUploaded(null);

        return true;
    };

    return {
        isAvailable: actions !== null,
        file,
        setFile,
        isUploading,
        create,
    };
}
