import { APP_SECTIONS } from '@/components/app-sections';
import type { TAppSection } from '@/components/app-sections';
import { useCurrentUrl } from '@/hooks/use-current-url';

/**
 * The section the current page belongs to: the first whose URL matches, or
 * Projects for pages outside the named sections.
 */
export function useCurrentSection(): TAppSection {
    const url = useCurrentUrl();
    const sections = Object.entries(APP_SECTIONS) as Array<
        [TAppSection, (typeof APP_SECTIONS)[TAppSection]]
    >;

    return (
        sections.find(([, section]) => section.isCurrent?.(url))?.[0] ??
        'projects'
    );
}
