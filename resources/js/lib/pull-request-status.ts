/** How old a pull request's stored status can be before it looks stale. */
const STALE_STATUS_AFTER_MS = 10 * 60 * 1000;

/**
 * Whether a pull request's status was last synced long enough ago that it
 * should be shown muted.
 */
export function isPullRequestStatusStale(lastSyncedAt: string): boolean {
    return (
        Date.now() - new Date(lastSyncedAt).getTime() > STALE_STATUS_AFTER_MS
    );
}
