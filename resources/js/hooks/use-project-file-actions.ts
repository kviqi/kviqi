import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { PROJECT_FILES_PROPS } from '@/hooks/use-project-files-live';
import type { TProjectFileData } from '@/lib/project-files';
import {
    destroy as destroyFile,
    read as readFile,
    update as updateFile,
} from '@/routes/files';

export interface IUseProjectFileActionsReturn {
    isRenaming: boolean;
    /** Why the last rename was refused, to show under the name. */
    renameError: string | undefined;
    isDeleting: boolean;
    isRereading: boolean;
    rename(name: string, onDone: () => void): void;
    remove(onDone: () => void): void;
    /** Read the file again; refused while a read is under way. */
    reread(): void;
}

/**
 * Renames, deletes or reads a file again, with a toast either way, then calls
 * `onChanged` so whatever shows it loads again (this tab gets no broadcast of
 * its own change).
 */
export function useProjectFileActions(
    file: TProjectFileData,
    onChanged: () => void,
): IUseProjectFileActionsReturn {
    const [isRenaming, setIsRenaming] = useState(false);
    const [renameError, setRenameError] = useState<string | undefined>();
    const [isDeleting, setIsDeleting] = useState(false);
    const [isRereading, setIsRereading] = useState(false);
    const options = {
        only: PROJECT_FILES_PROPS,
        preserveScroll: true,
        preserveState: true,
    };

    return {
        isRenaming,
        renameError,
        isDeleting,
        isRereading,
        rename: (name, onDone) =>
            router.put(
                updateFile.url(file.public_id),
                { name },
                {
                    ...options,
                    onStart: () => {
                        setIsRenaming(true);
                        setRenameError(undefined);
                    },
                    onSuccess: () => {
                        toast.success('File renamed');
                        onChanged();
                        onDone();
                    },
                    onError: (errors) =>
                        setRenameError(
                            errors.name ?? 'Could not rename the file',
                        ),
                    onFinish: () => setIsRenaming(false),
                },
            ),
        remove: (onDone) =>
            router.delete(destroyFile.url(file.public_id), {
                ...options,
                onStart: () => setIsDeleting(true),
                onSuccess: () => {
                    toast.success('File deleted');
                    onChanged();
                    onDone();
                },
                onError: () => toast.error('Could not delete the file'),
                onFinish: () => setIsDeleting(false),
            }),
        reread: () =>
            router.post(
                readFile.url(file.public_id),
                {},
                {
                    ...options,
                    onStart: () => setIsRereading(true),
                    onSuccess: () => {
                        toast.success('Reading it again');
                        onChanged();
                    },
                    onError: (errors) =>
                        toast.error(errors.file ?? 'Could not read it again'),
                    onFinish: () => setIsRereading(false),
                },
            ),
    };
}
