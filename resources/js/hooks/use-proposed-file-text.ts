import { useHttp } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { file as approvalFile } from '@/routes/inbox/approvals';

type TProposedFileTextData =
    App.Actions.AgentApproval.Data.ProposedFileTextData;

export interface IUseProposedFileTextReturn {
    /** The whole text, once loaded; null before, or when it couldn't load. */
    content: string | null;
    isLoading: boolean;
    failed: boolean;
}

/**
 * The whole text of a file an agent proposes to save, loaded when `enabled`.
 * The card carries only its start, so this is what you read before approving.
 */
export function useProposedFileText(
    approvalPublicId: string,
    enabled: boolean,
): IUseProposedFileTextReturn {
    const { submit } = useHttp<Record<string, never>, TProposedFileTextData>(
        {},
    );
    const [loaded, setLoaded] = useState<{
        key: string;
        content: string | null;
    } | null>(null);

    useEffect(() => {
        if (!enabled || loaded?.key === approvalPublicId) {
            return;
        }

        let isCurrent = true;

        submit(approvalFile(approvalPublicId))
            .then((response) => {
                if (isCurrent) {
                    setLoaded({
                        key: approvalPublicId,
                        content: response.content,
                    });
                }
            })
            .catch(() => {
                if (isCurrent) {
                    setLoaded({ key: approvalPublicId, content: null });
                }
            });

        return () => {
            isCurrent = false;
        };
    }, [approvalPublicId, enabled, loaded?.key, submit]);

    const isCurrentLoad = loaded?.key === approvalPublicId;

    return {
        content: isCurrentLoad ? loaded.content : null,
        isLoading: enabled && !isCurrentLoad,
        failed: isCurrentLoad && loaded.content === null,
    };
}
