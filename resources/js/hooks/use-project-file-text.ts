import { useHttp } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import { toast } from 'sonner';
import { text as fileText } from '@/routes/files';

type TProjectFileChunkData = App.Actions.ProjectFile.Data.ProjectFileChunkData;
type TProjectFileTextData = App.Actions.ProjectFile.Data.ProjectFileTextData;

export interface IUseProjectFileTextReturn {
    chunks: TProjectFileChunkData[];
    isLoading: boolean;
    hasMore: boolean;
    loadMore(): void;
}

/**
 * A file's text, for its preview: the whole of a short file, or the first
 * parts of a long one with more on request. Loads again for a new version.
 */
export function useProjectFileText(
    filePublicId: string,
    versionNumber: number,
): IUseProjectFileTextReturn {
    const { submit } = useHttp<Record<string, never>, TProjectFileTextData>({});
    const [loaded, setLoaded] = useState<{
        key: string;
        chunks: TProjectFileChunkData[];
        nextChunk: number | null;
    } | null>(null);
    const [isLoading, setIsLoading] = useState(false);
    const key = `${filePublicId}:${versionNumber}`;

    const load = useCallback(
        async (fromChunk: number | null, append: boolean): Promise<void> => {
            setIsLoading(true);

            try {
                const response = await submit(
                    fileText(
                        { file: filePublicId },
                        {
                            query:
                                fromChunk === null
                                    ? {}
                                    : { from_chunk: fromChunk },
                        },
                    ),
                );
                setLoaded((current) => ({
                    key,
                    chunks: [
                        ...(append && current?.key === key
                            ? current.chunks
                            : []),
                        ...response.chunks,
                    ],
                    nextChunk:
                        response.has_more && response.to_chunk !== null
                            ? response.to_chunk + 1
                            : null,
                }));
            } catch {
                toast.error('Could not load the file’s text');
            } finally {
                setIsLoading(false);
            }
        },
        [filePublicId, key, submit],
    );

    useEffect(() => {
        const timeoutId = window.setTimeout(() => void load(null, false), 0);

        return () => window.clearTimeout(timeoutId);
    }, [load]);

    const current = loaded?.key === key ? loaded : null;

    return {
        chunks: current?.chunks ?? [],
        isLoading: isLoading || current === null,
        hasMore: current?.nextChunk != null,
        loadMore: () => {
            if (current?.nextChunk != null && !isLoading) {
                void load(current.nextChunk, true);
            }
        },
    };
}
