import { index as forYouIndex } from '@/routes/for-you';

export type TForYouView = App.Enums.ForYouView;
export type TForYouData = App.Actions.ForYou.Data.ForYouData;
export type TForYouTodo = App.Actions.ForYou.Data.ForYouTodoData;
export type TActivityData = App.Actions.Activity.Data.ActivityData;

/** One row on the For you page: a todo, with the line it came with, or a line alone. */
export type TForYouItem =
    | { type: 'todo'; entry: TForYouTodo }
    | { type: 'line'; line: TActivityData };

interface IForYouViewInfo {
    title: string;
    description: string;
}

/** Each view's title and the line under it on the page. */
export const FOR_YOU_VIEWS: Record<TForYouView, IForYouViewInfo> = {
    everything: {
        title: 'Everything',
        description: 'What waits on you, your todos and your updates.',
    },
    needs_you: {
        title: 'Needs you',
        description: "Agents' questions and plans waiting for your answer.",
    },
    unread: {
        title: 'Unread',
        description: "What you haven't opened yet.",
    },
    today: {
        title: 'Today',
        description: 'Todos due or planned for today, and any you missed.',
    },
    upcoming: {
        title: 'Upcoming',
        description: 'Todos you asked to be reminded of, soonest first.',
    },
    no_date: { title: 'No date', description: 'Todos with no date yet.' },
    done: { title: 'Done', description: 'Todos you finished, latest first.' },
    people: {
        title: 'From people',
        description: 'When someone assigns or tags you, or replies to you.',
    },
    agents: {
        title: 'From agents',
        description: 'What your agents did that has no todo.',
    },
    cleared: {
        title: 'Cleared',
        description: 'Notifications you cleared. Restore one to bring it back.',
    },
};

/** The For you page for a view, keeping the project filter when there is one. */
export function forYouUrl(view: TForYouView, project: string | null): string {
    return forYouIndex.url({
        query: {
            ...(view === 'everything' ? {} : { view }),
            ...(project ? { project } : {}),
        },
    });
}

/** The key the page selects a todo by. */
export function todoItemKey(entry: TForYouTodo): string {
    return `todo:${entry.todo.public_id}`;
}

/** The key the page selects a line by. */
export function lineItemKey(line: TActivityData): string {
    return `line:${line.id}`;
}

/** The row with this key, if the page still shows it. */
export function findForYouItem(
    data: TForYouData,
    key: string | null,
): TForYouItem | null {
    const entry = data.todos.find((todo) => todoItemKey(todo) === key);

    if (entry) {
        return { type: 'todo', entry };
    }

    const line = [...data.needs, ...data.updates].find(
        (candidate) => lineItemKey(candidate) === key,
    );

    return line ? { type: 'line', line } : null;
}

/** The line it came with, unread and not yet opened. */
export function isTodoUnread(entry: TForYouTodo): boolean {
    return entry.activity !== null && !entry.activity.is_read;
}

/** An agent's question or plan, waiting on the person. */
export function waitsOnYou(line: TActivityData): boolean {
    return line.kind === 'agent_question' || line.kind === 'agent_plan';
}

/** What answering a line that waits on the person is called. */
export function needsActionLabel(line: TActivityData): string {
    return line.kind === 'agent_plan' ? 'Review plan' : 'Answer';
}

export type TForYouPillTone = 'danger' | 'success' | 'warning';

export interface IForYouPill {
    label: string;
    tone: TForYouPillTone;
}

/**
 * What a todo's result says at a glance: the agent run that posted it could
 * not finish, or the verdict of the review it was.
 */
export function resultPillOf(entry: TForYouTodo): IForYouPill | null {
    const comment = entry.todo.comment;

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

/** A todo's title without the "Karl Koder on: " its author already shows. */
export function todoDisplayTitle(entry: TForYouTodo): string {
    const author = entry.todo.comment?.author_name;
    const prefix = author ? `${author} on: ` : null;

    return prefix && entry.todo.title.startsWith(prefix)
        ? entry.todo.title.slice(prefix.length)
        : entry.todo.title;
}
