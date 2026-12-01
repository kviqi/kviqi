import { router, useHttp } from '@inertiajs/react';
import { useEffect, useSyncExternalStore } from 'react';
import type { TStatusData } from '@/components/containers/types';
import { index as containerStatusesIndex } from '@/routes/containers/statuses';

type TStatusesEntry = TStatusData[] | 'loading' | 'unavailable';

const statusesByContainer = new Map<string, TStatusesEntry>();
const listeners = new Set<() => void>();
let cachedPathname: string | null = null;

function notify(): void {
    listeners.forEach((listener) => listener());
}

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => {
        listeners.delete(listener);
    };
}

if (typeof window !== 'undefined') {
    router.on('navigate', (event) => {
        const pathname = new URL(event.detail.page.url, window.location.origin)
            .pathname;

        if (cachedPathname !== null && pathname !== cachedPathname) {
            statusesByContainer.clear();
            notify();
        }

        cachedPathname = pathname;
    });
}

/**
 * Loads another container's statuses on demand (pass null to skip), cached
 * per container until the user leaves the page. Returns null while loading,
 * or when the viewer cannot see that container.
 */
export function useContainerStatuses(
    containerPublicId: string | null,
): TStatusData[] | null {
    const { submit } = useHttp<Record<string, never>, TStatusData[]>({});
    const entry = useSyncExternalStore(
        subscribe,
        () =>
            containerPublicId
                ? statusesByContainer.get(containerPublicId)
                : undefined,
        () => undefined,
    );

    useEffect(() => {
        if (!containerPublicId || entry !== undefined) {
            return;
        }

        let wasCancelled = false;

        statusesByContainer.set(containerPublicId, 'loading');
        notify();

        submit(containerStatusesIndex(containerPublicId), {
            onCancel: () => {
                wasCancelled = true;
            },
        })
            .then((statuses) => {
                statusesByContainer.set(
                    containerPublicId,
                    Array.isArray(statuses) ? statuses : 'unavailable',
                );
            })
            .catch(() => {
                if (wasCancelled) {
                    statusesByContainer.delete(containerPublicId);
                } else {
                    statusesByContainer.set(containerPublicId, 'unavailable');
                }
            })
            .finally(notify);
    }, [containerPublicId, entry, submit]);

    return Array.isArray(entry) ? entry : null;
}
