import type { Auth } from '@/types';

/**
 * Whether the user can manage workspace/stack settings UI.
 * Matches Gate::before (platform admin) + isStackAdmin().
 */
export function canManageStack(user: Auth['user'] | null | undefined): boolean {
    return Boolean(user?.is_admin) || user?.stack_role === 'admin';
}
