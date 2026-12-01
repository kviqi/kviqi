import { useHttp } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import { toast } from 'sonner';
import { onWorkspaceChange } from '@/lib/workspace-realtime';
import { show as showFile } from '@/routes/files';

type TProjectFileDetailData =
    App.Actions.ProjectFile.Data.ProjectFileDetailData;

export interface IUseProjectFileReturn {
    /** The file with its versions, or null until it loads. */
    detail: TProjectFileDetailData | null;
    refetch(): Promise<void>;
}

/**
 * One file with its versions, for its sheet, loaded while `filePublicId` is
 * set and loaded again when someone changes it or kviqi finishes reading it.
 */
export function useProjectFile(
    filePublicId: string | null,
): IUseProjectFileReturn {
    const { submit } = useHttp<Record<string, never>, TProjectFileDetailData>(
        {},
    );
    const [detail, setDetail] = useState<TProjectFileDetailData | null>(null);

    const refetch = useCallback(async (): Promise<void> => {
        if (filePublicId === null) {
            return;
        }

        try {
            setDetail(await submit(showFile({ file: filePublicId })));
        } catch {
            toast.error('Could not load the file');
        }
    }, [filePublicId, submit]);

    useEffect(() => {
        const timeoutId = window.setTimeout(() => void refetch(), 0);

        return () => window.clearTimeout(timeoutId);
    }, [refetch]);

    useEffect(
        () =>
            onWorkspaceChange('project_file', (payload) => {
                if (payload.public_id === filePublicId) {
                    void refetch();
                }
            }),
        [filePublicId, refetch],
    );

    return {
        detail: detail?.file.public_id === filePublicId ? detail : null,
        refetch,
    };
}
