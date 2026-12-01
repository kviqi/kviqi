import { useMediaQuery } from '@/hooks/use-mobile';

/**
 * Whether the screen is at least Tailwind's `lg`, wide enough for a list and a
 * detail pane side by side. Wide on the server.
 */
export function useIsWideScreen(): boolean {
    return useMediaQuery('(min-width: 1024px)', true);
}
