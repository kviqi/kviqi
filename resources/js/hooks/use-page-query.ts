import { usePage } from '@inertiajs/react';
import { useMemo } from 'react';

/** The query string of a page URL such as Inertia's `page.url`. */
export function pageQuery(url: string): URLSearchParams {
    return new URL(url, 'http://localhost').searchParams;
}

/** The current page's query string. */
export function usePageQuery(): URLSearchParams {
    const { url } = usePage();

    return useMemo(() => pageQuery(url), [url]);
}
