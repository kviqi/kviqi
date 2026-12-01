import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { getEcho } from '@/lib/echo';
import { showNotificationToast } from '@/lib/notification-toast';
import {
    handleWorkspaceChanged,
    setWorkspacePageProps,
} from '@/lib/workspace-realtime';

const WORKSPACE_CHANGED_EVENT = '.WorkspaceChanged';
const NOTIFIED_EVENT = '.Notified';

/**
 * Subscribe the authenticated shell to stack + user workspace invalidation
 * events, and pop up what is meant for this person in a toast.
 */
export function useWorkspaceRealtime(): void {
    const page = usePage();
    const stackPublicId = page.props.workspace?.public_id ?? null;
    const userId = page.props.auth?.user?.id ?? null;

    useEffect(() => {
        setWorkspacePageProps(page.props);
    }, [page.props]);

    useEffect(() => {
        if (stackPublicId === null || userId === null) {
            return;
        }

        const echo = getEcho();

        if (echo === null) {
            return;
        }

        const stackChannel = echo.private(`stacks.${stackPublicId}`);
        const userChannel = echo.private(`users.${userId}`);

        stackChannel.listen(WORKSPACE_CHANGED_EVENT, handleWorkspaceChanged);
        userChannel.listen(WORKSPACE_CHANGED_EVENT, handleWorkspaceChanged);
        userChannel.listen(NOTIFIED_EVENT, showNotificationToast);

        return () => {
            stackChannel.stopListening(
                WORKSPACE_CHANGED_EVENT,
                handleWorkspaceChanged,
            );
            userChannel.stopListening(
                WORKSPACE_CHANGED_EVENT,
                handleWorkspaceChanged,
            );
            userChannel.stopListening(NOTIFIED_EVENT, showNotificationToast);
            echo.leave(`stacks.${stackPublicId}`);
            echo.leave(`users.${userId}`);
        };
    }, [stackPublicId, userId]);
}
