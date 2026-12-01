import { router } from '@inertiajs/react';

/** Refresh the shared `next_todo` prop (lazy on standard visits; request it on partial reload). */
export function reloadNextTodo(): void {
    router.reload({
        only: ['next_todo'],
    });
}
