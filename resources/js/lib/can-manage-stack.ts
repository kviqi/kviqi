import type { Auth } from '@/types';

/**
 * Whether the user is a guest, who sees only the projects they're added to
 * and can't use agents or routines. Matches User::isGuest().
 */
export function isGuest(user: Auth['user'] | null | undefined): boolean {
    return !user?.is_admin && user?.stack_role === 'guest';
}

/**
 * Whether the user can manage workspace/stack settings UI.
 * Matches Gate::before (platform admin) + isStackAdmin().
 */
export function canManageStack(user: Auth['user'] | null | undefined): boolean {
    return Boolean(user?.is_admin) || user?.stack_role === 'admin';
}
