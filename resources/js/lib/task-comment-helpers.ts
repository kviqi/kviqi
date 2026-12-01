export type TTaskCommentData = App.Actions.TaskComment.Data.TaskCommentData;

export function countTaskComments(comments: TTaskCommentData[]): number {
    return comments.reduce(
        (total, comment) => total + 1 + comment.replies.length,
        0,
    );
}

export function formatCommentTimestamp(iso: string): string {
    const date = new Date(iso);
    const diffSeconds = Math.round((date.getTime() - Date.now()) / 1000);
    const absSeconds = Math.abs(diffSeconds);
    const rtf = new Intl.RelativeTimeFormat(undefined, { numeric: 'auto' });

    if (absSeconds < 60) {
        return rtf.format(diffSeconds, 'second');
    }

    const diffMinutes = Math.round(diffSeconds / 60);

    if (Math.abs(diffMinutes) < 60) {
        return rtf.format(diffMinutes, 'minute');
    }

    const diffHours = Math.round(diffMinutes / 60);

    if (Math.abs(diffHours) < 24) {
        return rtf.format(diffHours, 'hour');
    }

    const diffDays = Math.round(diffHours / 24);

    if (Math.abs(diffDays) < 30) {
        return rtf.format(diffDays, 'day');
    }

    return date.toLocaleString();
}

export function isCommentAuthor(
    authorEmail: string,
    currentUserEmail: string | null | undefined,
): boolean {
    if (!currentUserEmail) {
        return false;
    }

    return authorEmail === currentUserEmail;
}

/** The id of a comment's element in a task's conversation, to scroll to it. */
export function taskCommentElementId(commentPublicId: string): string {
    return `task-comment-${commentPublicId}`;
}

/**
 * Scrolls a task's conversation to a comment and focuses it, so it shows
 * highlighted. False when the comment isn't on screen yet.
 */
export function focusTaskComment(commentPublicId: string): boolean {
    const element = document.getElementById(
        taskCommentElementId(commentPublicId),
    );

    if (element === null) {
        return false;
    }

    element.scrollIntoView({ behavior: 'smooth', block: 'center' });
    element.focus({ preventScroll: true });

    return true;
}
