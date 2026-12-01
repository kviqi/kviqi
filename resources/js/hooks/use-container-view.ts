import { useCallback, useSyncExternalStore } from 'react';

export type TContainerView = App.Enums.ContainerView;

const CONTAINER_VIEW_STORAGE_PREFIX = 'container-view:';

const listeners = new Set<() => void>();

function storageKey(containerPublicId: string): string {
    return `${CONTAINER_VIEW_STORAGE_PREFIX}${containerPublicId}`;
}

function isBuiltInView(value: string): value is TContainerView {
    return value === 'list' || value === 'board';
}

function readStoredSelection(containerPublicId: string): string | null {
    if (typeof window === 'undefined') {
        return null;
    }

    const stored = localStorage.getItem(storageKey(containerPublicId));

    return stored && stored.length > 0 ? stored : null;
}

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

export interface IUseContainerViewReturn {
    view: string;
    setView(view: string): void;
}

/**
 * The viewer's own choice for a container wins over the server default.
 * The stored value is "list", "board", or a saved view's public id.
 * A stored id that no longer exists falls back to the container default.
 */
export function useContainerView(
    containerPublicId: string,
    defaultView: TContainerView,
    savedViewIds: string[],
): IUseContainerViewReturn {
    const storedView = useSyncExternalStore(
        subscribe,
        () => readStoredSelection(containerPublicId),
        () => null,
    );

    const setView = useCallback(
        (view: string): void => {
            localStorage.setItem(storageKey(containerPublicId), view);
            listeners.forEach((listener) => listener());
        },
        [containerPublicId],
    );

    const view =
        storedView !== null &&
        (isBuiltInView(storedView) || savedViewIds.includes(storedView))
            ? storedView
            : defaultView;

    return { view, setView };
}
