import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import { onWorkspaceChange } from '@/lib/workspace-realtime';

/** The page props a change to the project's files reloads. */
export const PROJECT_FILES_PROPS = ['files'];

/** Reloads the page's file list when someone changes a file in this project. */
export function useProjectFilesLive(containerPublicId: string): void {
    useEffect(
        () =>
            onWorkspaceChange('project_file', (payload) => {
                if (payload.container_public_id === containerPublicId) {
                    router.reload({ only: PROJECT_FILES_PROPS });
                }
            }),
        [containerPublicId],
    );
}
