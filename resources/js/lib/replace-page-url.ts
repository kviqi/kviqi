import { router } from '@inertiajs/react';
import type { MouseEvent } from 'react';

/**
 * Changes the page URL on the client only: nothing is fetched, and the
 * page's state and scroll stay as they are.
 */
export function replacePageUrl(url: string): void {
    router.replace({ url, preserveState: true, preserveScroll: true });
}

/**
 * A link's click handler that changes the URL in place. Clicks with a
 * modifier key are left to the browser, so they can open a new tab.
 */
export function replacePageUrlOnClick(
    event: MouseEvent<Element>,
    url: string,
): void {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    event.preventDefault();
    replacePageUrl(url);
}
