import { router, usePage } from '@inertiajs/react';
import { useEffect } from 'react';

type TForYouCounts = App.Actions.ForYou.Data.ForYouCountsData;

/** The longest wait `setTimeout` keeps; a later reminder is checked again then. */
const MAX_DELAY_MS = 2_147_000_000;

/**
 * Refreshes the For you list, its counts and the badge when the next task or
 * todo put off until later comes back, so it shows without a reload.
 */
export function useForYouReminderRefresh(): void {
    const nextReminderAt = usePage<{ for_you_counts?: TForYouCounts }>().props
        .for_you_counts?.next_reminder_at;

    useEffect(() => {
        if (!nextReminderAt) {
            return;
        }

        const delay = Math.min(
            Math.max(new Date(nextReminderAt).getTime() - Date.now(), 0) + 1000,
            MAX_DELAY_MS,
        );
        const timeoutId = window.setTimeout(() => {
            router.reload({
                only: ['for_you', 'for_you_counts', 'activity_unread_count'],
            });
        }, delay);

        return () => window.clearTimeout(timeoutId);
    }, [nextReminderAt]);
}
