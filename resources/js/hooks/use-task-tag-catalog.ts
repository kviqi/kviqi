import { router, useHttp } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import { toast } from 'sonner';
import type { TContainerTaskData } from '@/components/containers/types';
import { index, promote, store, update } from '@/routes/tags';

type TTag = TContainerTaskData['tags'][number];

export function useTaskTagCatalog(containerPublicId: string, enabled: boolean) {
    const [tags, setTags] = useState<TTag[]>([]);
    const [isLoading, setIsLoading] = useState(enabled);
    const [loadedForOpen, setLoadedForOpen] = useState(enabled);

    if (enabled !== loadedForOpen) {
        setLoadedForOpen(enabled);

        if (enabled) {
            setIsLoading(true);
        }
    }

    const { submit: listTags } = useHttp();
    const mutation = useHttp({ name: '', color: 'blue' as TTag['color'] });

    const requestTags = useCallback(
        () => listTags(index({ container: containerPublicId })),
        [containerPublicId, listTags],
    );

    const reload = useCallback(async (): Promise<void> => {
        setIsLoading(true);

        try {
            setTags((await requestTags()) as TTag[]);
        } catch {
            toast.error('Could not load tags');
        } finally {
            setIsLoading(false);
        }
    }, [requestTags]);

    useEffect(() => {
        if (!enabled) {
            return;
        }

        void requestTags()
            .then((result) => setTags(result as TTag[]))
            .catch(() => toast.error('Could not load tags'))
            .finally(() => setIsLoading(false));
    }, [enabled, containerPublicId, requestTags]);

    const create = async (
        name: string,
        color: TTag['color'],
    ): Promise<TTag | null> => {
        try {
            mutation.transform(() => ({ name, color }));
            const tag = (await mutation.submit(
                store({ container: containerPublicId }),
            )) as TTag;
            setTags((current) =>
                [
                    ...current.filter(
                        (item) => item.public_id !== tag.public_id,
                    ),
                    tag,
                ].sort((a, b) => a.name.localeCompare(b.name)),
            );
            toast.success('Tag created');

            return tag;
        } catch {
            toast.error('Could not create tag');

            return null;
        }
    };

    const edit = async (
        tag: TTag,
        name: string,
        color: TTag['color'],
    ): Promise<boolean> => {
        try {
            mutation.transform(() => ({ name, color }));
            const saved = (await mutation.submit(
                update({ tag: tag.public_id }),
            )) as TTag;
            setTags((current) =>
                current.map((item) =>
                    item.public_id === tag.public_id ? saved : item,
                ),
            );
            router.reload({ only: ['tasks', 'task'] });
            toast.success('Tag updated');

            return true;
        } catch {
            toast.error('Could not update tag');

            return false;
        }
    };

    const makeGlobal = async (tag: TTag): Promise<TTag | null> => {
        try {
            const globalTag = (await mutation.submit(
                promote({ tag: tag.public_id }),
            )) as TTag;
            await reload();
            router.reload({ only: ['tasks', 'task'] });
            toast.success('Tag made global');

            return globalTag;
        } catch {
            toast.error('Could not make tag global');

            return null;
        }
    };

    return {
        tags,
        isLoading,
        processing: mutation.processing,
        errors: mutation.errors,
        create,
        edit,
        makeGlobal,
    };
}
