import { index as forYouIndex } from '@/routes/for-you';

export type TForYouView = App.Enums.ForYouView;
export type TForYouData = App.Actions.ForYou.Data.ForYouData;
export type TForYouGroup = App.Actions.ForYou.Data.ForYouGroupData;
export type TActivityData = App.Actions.Activity.Data.ActivityData;
export type TTodoData = App.Actions.Todo.Data.TodoData;

/** One row on the For you page: a task that changed, or a todo. */
export type TForYouItem =
    | { type: 'group'; group: TForYouGroup }
    | { type: 'todo'; todo: TTodoData };

interface IForYouViewInfo {
    title: string;
    description: string;
}

/** Each list's title and the line under it on the page. */
export const FOR_YOU_VIEWS: Record<TForYouView, IForYouViewInfo> = {
    inbox: {
        title: 'Inbox',
        description:
            "One row for each task that changed. Opening a row marks it read; press ✓ when you're done with it.",
    },
    later: {
        title: 'Later',
        description:
            'What you put off. Each comes back to your inbox as new at its time.',
    },
    todos: { title: 'Todos', description: 'Your own todos, by deadline.' },
    done: {
        title: 'Done',
        description: 'Rows you marked done and todos you finished.',
    },
};

/** The For you page for a list, keeping the project filter when there is one. */
export function forYouUrl(view: TForYouView, project: string | null): string {
    return forYouIndex.url({
        query: {
            ...(view === 'inbox' ? {} : { view }),
            ...(project ? { project } : {}),
        },
    });
}

/** The key the page selects a row by. It stays the same when a task gets a new line. */
export function groupItemKey(group: TForYouGroup): string {
    return `group:${group.task?.public_id ?? group.key}`;
}

export function todoItemKey(todo: TTodoData): string {
    return `todo:${todo.public_id}`;
}

/** The row with this key, if the page still shows it. */
export function findForYouItem(
    data: TForYouData,
    key: string | null,
): TForYouItem | null {
    const group = data.groups.find((g) => groupItemKey(g) === key);

    if (group) {
        return { type: 'group', group };
    }

    const todo = data.todos.find((t) => todoItemKey(t) === key);

    return todo ? { type: 'todo', todo } : null;
}

export function isGroupNew(group: TForYouGroup): boolean {
    return group.unread_count > 0;
}

/** What a row is called: its task, or its one line when that is about no task. */
export function groupTitle(group: TForYouGroup): string {
    return group.task?.title ?? group.lines[0].title;
}

/** "17 updates", or nothing for a task with one line. */
export function groupCountLabel(group: TForYouGroup): string | null {
    return group.lines.length > 1 ? `${group.lines.length} updates` : null;
}

/** An agent's question or plan, waiting on the person. */
export function waitsOnYou(line: TActivityData): boolean {
    return line.kind === 'agent_question' || line.kind === 'agent_plan';
}

/** What answering a line that waits on the person is called. */
export function needsActionLabel(line: TActivityData): string {
    return line.kind === 'agent_plan' ? 'Review plan' : 'Answer';
}

/** The line an agent waits on the person's answer to, when one does. */
export function waitingLineOf(group: TForYouGroup): TActivityData | null {
    return group.needs_you ? (group.lines.find(waitsOnYou) ?? null) : null;
}

export type TForYouPillTone = 'danger' | 'success' | 'warning' | 'info';

export interface IForYouPill {
    label: string;
    tone: TForYouPillTone;
}

type TCommentSummary = App.Actions.Todo.Data.TodoCommentSummaryData;

/** What an agent's result says at a glance: it could not finish, or a review's verdict. */
export function resultPillOf(
    comment: TCommentSummary | null | undefined,
): IForYouPill | null {
    if (comment?.run_failed) {
        return { label: "Couldn't finish", tone: 'danger' };
    }

    if (comment?.review_verdict === 'approved') {
        return { label: 'Approved', tone: 'success' };
    }

    return comment?.review_verdict === 'changes_requested'
        ? { label: 'Changes requested', tone: 'warning' }
        : null;
}

/** A row's pill: an agent waiting on the person first, else its newest result. */
export function groupPillOf(group: TForYouGroup): IForYouPill | null {
    const waiting = waitingLineOf(group);

    if (waiting) {
        return {
            label:
                waiting.kind === 'agent_plan'
                    ? 'Plan to review'
                    : 'Needs your answer',
            tone: 'info',
        };
    }

    return resultPillOf(group.result);
}

export interface IRemindPreset {
    label: string;
    /** When it goes off, as the menu shows it beside the label. */
    hint: string;
    at: Date;
}

function atClock(now: Date, daysAhead: number, hour: number): Date {
    const date = new Date(now);
    date.setDate(date.getDate() + daysAhead);
    date.setHours(hour, 0, 0, 0);

    return date;
}

function clockOf(date: Date): string {
    return date.toLocaleTimeString(undefined, {
        hour: '2-digit',
        minute: '2-digit',
    });
}

/**
 * "Remind me later" times for a For you row: in an hour, 15:00 today while
 * that is still ahead, and 8:00 tomorrow.
 */
export function forYouRemindPresets(now: Date = new Date()): IRemindPreset[] {
    const inAnHour = new Date(now.getTime() + 60 * 60_000);
    const afternoon = atClock(now, 0, 15);
    const tomorrow = atClock(now, 1, 8);

    return [
        { label: 'In 1 hour', hint: clockOf(inAnHour), at: inAnHour },
        ...(afternoon > now
            ? [{ label: '15:00 today', hint: 'Today', at: afternoon }]
            : []),
        {
            label: '8:00 tomorrow',
            hint: tomorrow.toLocaleDateString(undefined, { weekday: 'short' }),
            at: tomorrow,
        },
    ];
}

/** "Tue 08:00", for when a row put off comes back. */
export function formatRemindAt(iso: string): string {
    return new Date(iso).toLocaleString(undefined, {
        weekday: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });
}
