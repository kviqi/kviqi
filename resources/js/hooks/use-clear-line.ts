import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import type { TActivityData } from '@/lib/for-you';
import { archive, restore } from '@/routes/activity';

/**
 * Clears a line into Cleared, or puts a cleared one back, with a toast either
 * way.
 */
export function useClearLine(line: TActivityData): () => void {
    return () => {
        const isRestoring = line.is_archived;
        const options = {
            preserveScroll: true,
            onSuccess: () =>
                toast.success(isRestoring ? 'Restored' : 'Cleared'),
            onError: () =>
                toast.error(
                    isRestoring ? 'Could not restore it' : 'Could not clear it',
                ),
        };

        if (isRestoring) {
            router.delete(restore.url(line.id), options);
        } else {
            router.post(archive.url(line.id), {}, options);
        }
    };
}
