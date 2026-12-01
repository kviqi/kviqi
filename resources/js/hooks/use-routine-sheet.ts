import { usePage } from '@inertiajs/react';
import { pageQuery } from '@/hooks/use-page-query';
import { replacePageUrl } from '@/lib/replace-page-url';

/** `new` opens the sheet for a new routine, `edit` for the routine on its own page. */
export type TRoutineSheetMode = 'new' | 'edit';

const MODES: TRoutineSheetMode[] = ['new', 'edit'];

/** What a new routine starts from, besides the blank form. */
const STARTERS = ['agent', 'template'];

/**
 * A page URL with the routine sheet open in that mode, starting from a
 * template when one is given, or closed (which also drops `agent` and
 * `template`); its other query params stay.
 */
export function routineSheetUrl(
    pageUrl: string,
    mode: TRoutineSheetMode | null,
    templateKey: string | null = null,
): string {
    const url = new URL(pageUrl, 'http://localhost');

    MODES.forEach((each) => url.searchParams.delete(each));

    if (mode === null) {
        STARTERS.forEach((each) => url.searchParams.delete(each));
    } else {
        url.searchParams.set(mode, '1');
    }

    if (templateKey !== null) {
        url.searchParams.set('template', templateKey);
    }

    return `${url.pathname}${url.search}`;
}

export interface IUseRoutineSheetReturn {
    mode: TRoutineSheetMode | null;
    /** An agent to start a new routine with, from `?agent=<public id>`. */
    agentPublicId: string | null;
    /** A template to start a new routine from, from `?template=<key>`. */
    templateKey: string | null;
    open(mode: TRoutineSheetMode, templateKey?: string | null): void;
    onOpenChange(open: boolean): void;
}

/**
 * The new or edit routine sheet, driven by `?new=1` or `?edit=1` on the page
 * you are on, so the Routines panel and an agent's page can open it too.
 */
export function useRoutineSheet(): IUseRoutineSheetReturn {
    const query = pageQuery(usePage().url);
    const mode = MODES.find((each) => query.has(each)) ?? null;
    // Read when called: saving a new routine has already moved to its page.
    const liveUrl = (): string =>
        `${window.location.pathname}${window.location.search}`;

    return {
        mode,
        agentPublicId: query.get('agent'),
        templateKey: query.get('template'),
        open: (next, templateKey = null) =>
            replacePageUrl(routineSheetUrl(liveUrl(), next, templateKey)),
        onOpenChange: (open) => {
            if (!open) {
                replacePageUrl(routineSheetUrl(liveUrl(), null));
            }
        },
    };
}
