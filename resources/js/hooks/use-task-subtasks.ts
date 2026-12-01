import { useHttp } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import { toast } from 'sonner';
import { index as subtasksIndex } from '@/routes/tasks/subtasks';

export type TTaskSubtaskData = App.Actions.Task.Data.TaskData;

export interface IUseTaskSubtasksReturn {
    subtasks: TTaskSubtaskData[];
    isLoading: boolean;
    refetch(): Promise<void>;
}

export function useTaskSubtasks(
    parentTaskPublicId: string | null,
    enabled: boolean,
    refreshToken = 0,
): IUseTaskSubtasksReturn {
    const { submit } = useHttp<Record<string, never>, TTaskSubtaskData[]>({});
    const [subtasks, setSubtasks] = useState<TTaskSubtaskData[]>([]);
    const [isLoading, setIsLoading] = useState(false);

    const refetch = useCallback(async (): Promise<void> => {
        if (!parentTaskPublicId) {
            setSubtasks([]);

            return;
        }

        setIsLoading(true);

        try {
            const response = await submit(
                subtasksIndex({ task: parentTaskPublicId }),
            );

            setSubtasks(Array.isArray(response) ? response : []);
        } catch {
            setSubtasks([]);
            toast.error('Could not load subtasks');
        } finally {
            setIsLoading(false);
        }
    }, [parentTaskPublicId, submit]);

    useEffect(() => {
        if (enabled && parentTaskPublicId) {
            void refetch();
        }
    }, [enabled, parentTaskPublicId, refreshToken, refetch]);

    return {
        subtasks,
        isLoading,
        refetch,
    };
}
