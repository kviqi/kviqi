import { router } from '@inertiajs/react';

/** Reload just the paired machines, quietly, to notice one paired elsewhere. */
export async function reloadRuntimes(): Promise<void> {
    router.reload({ only: ['runtimes'], showProgress: false });
}
