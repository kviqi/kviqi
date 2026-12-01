import { router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef } from 'react';

export interface IUseLazyPagePropReturn<TValue> {
    /** The prop, or undefined until it is loaded. */
    value: TValue | undefined;
    /**
     * Loads it with a partial reload. It loads only when it isn't there yet,
     * unless `fresh` asks for the latest even so. Stable across renders.
     */
    load(options?: { fresh?: boolean }): void;
}

/**
 * The props being loaded right now, shared by every component that reads
 * them, so two readers (such as the details panel and its sheet) ask once.
 */
const loadingProps = new Set<string>();

/**
 * A page prop the server sends only when asked for, such as the inbox's
 * `people`: read it, and load it when a dialog or panel first needs it.
 */
export function useLazyPageProp<TValue>(
    name: string,
): IUseLazyPagePropReturn<TValue> {
    const value = usePage<Record<string, unknown>>().props[name] as
        | TValue
        | undefined;
    const hasValueRef = useRef(value !== undefined);

    useEffect(() => {
        hasValueRef.current = value !== undefined;
    }, [value]);

    const load = useCallback(
        ({ fresh = false }: { fresh?: boolean } = {}): void => {
            if ((hasValueRef.current && !fresh) || loadingProps.has(name)) {
                return;
            }

            loadingProps.add(name);
            router.reload({
                only: [name],
                showProgress: false,
                onFinish: () => {
                    loadingProps.delete(name);
                },
            });
        },
        [name],
    );

    return { value, load };
}
