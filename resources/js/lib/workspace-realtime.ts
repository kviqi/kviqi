import { router } from '@inertiajs/react';
import { isEditableFocused } from '@/lib/editable-focus';

export type TWorkspaceChangePayload = {
    subject: string;
    public_id: string | null;
    /** On `agent_run` and `comment`: the task, or null when there is none. */
    task_public_id?: string | null;
    /** On `agent_run` and `agent_working`: the agent the change is about. */
    agent_public_id?: string | null;
    /** On `project_file`: the file's project. */
    container_public_id?: string | null;
};

type TRelatedIdKey = 'public_id' | 'task_public_id' | 'agent_public_id';

type TWorkspaceListener = (payload: TWorkspaceChangePayload) => void;

/** Subjects that change the sidebar's containers and status sets. */
const STACK_SIDEBAR_SUBJECTS = new Set([
    'task',
    'comment',
    'container',
    'status_set',
    'status',
    'team',
    'sprint_series',
]);

/**
 * Subjects that can change a bookmarked container's name or a bookmarked
 * chat's unread count, so they also reload the sidebar's bookmarks.
 */
const BOOKMARK_SUBJECTS = new Set([
    'container',
    'sprint_series',
    'conversation',
]);

const SUBJECT_PAGE_PROPS: Record<string, string[]> = {
    // Also `conversation_tasks`, only for a task it lists (see
    // `propsForWorkspaceChange`).
    // `containers` is the series settings list, so its task counts stay current.
    task: [
        'stats',
        'tasks',
        'status_summaries',
        'container',
        'containers',
        'include_done',
    ],
    comment: ['stats', 'tasks', 'status_summaries'],
    // A project's notice board and the overview's notes and recent activity.
    note: ['notes', 'board', 'recent_activity'],
    // A file was added, read, renamed, attached or deleted: the overview's
    // activity. The Files page of that project, a task sheet's files and an
    // open file's sheet listen for it themselves, for their own project or task.
    project_file: ['recent_activity'],
    container: [
        'stats',
        'container',
        'containers',
        'sprint_series',
        'tasks',
        'status_summaries',
        'include_done',
        'saved_view',
        'teams',
    ],
    status_set: ['statusSets', 'tasks', 'status_summaries', 'container'],
    status: ['statusSets', 'tasks', 'status_summaries', 'container'],
    team: ['stats', 'tasks'],
    // Series settings keeps its name, status set and sprint list on these props.
    sprint_series: [
        'container',
        'containers',
        'sprint_series',
        'tasks',
        'status_summaries',
        'include_done',
    ],
    ai_settings: ['settings', 'providers'],
    github_settings: ['settings', 'github'],
    // The stack's Greptile key was saved or removed.
    greptile_settings: ['greptile'],
    // The stack's kviqi GitHub App was made or disconnected.
    github_app: ['app'],
    repository: [
        'repositories',
        'container_repository',
        'issue_triggers',
        'trigger_events',
        'ci_triggers',
        'ci_trigger_events',
    ],
    // A GitHub issue trigger changed, or a webhook delivery was recorded.
    github_issue_trigger: ['issue_triggers', 'trigger_events'],
    // A GitHub CI failure trigger changed, or a webhook delivery was recorded.
    github_ci_trigger: ['ci_triggers', 'ci_trigger_events'],
    // A skill was added, changed or deleted: the skills pages and an agent's Skills card.
    skill: ['skills'],
    // A workspace's agent preset was added, changed or deleted.
    personality_preset: ['personality_presets'],
    // A task's pull requests live in component state (`useTaskPullRequests`),
    // which listens for this subject, so it reloads no page props.
    task_pull_requests: [],
    todo: ['todo', 'stats', 'for_you', 'for_you_counts'],
    standup: ['standup'],
    container_brief: ['container_brief'],
    // Reloading inbox/show marks the open conversation read on the server, so
    // the unread badge clears in the same request. A task page's chat panel
    // (`agent_chats`, `chat_unread_count`), the Ask tab's list (`chats`) and an
    // agent's chats in Details (`agent_chats`) show unread dots too.
    conversation: [
        'conversations',
        'conversation',
        'messages',
        'chats',
        'agent_chats',
        'chat_unread_count',
    ],
    // The tasks a chat is about changed: its chips, and the lists that count them.
    conversation_attached_tasks: ['attached_tasks', 'chats', 'agent_chats'],
    // A reaction, or an edit or delete of a message that is not the latest:
    // only the open conversation's messages change. It marks nothing read.
    conversation_messages: ['messages'],
    // Someone made tasks from a message in the open conversation, by hand or by
    // approving an agent's proposal.
    conversation_tasks: ['conversation_tasks'],
    // An agent's settings changed, which shows in the panel, on `/agents`,
    // on its own page and in assignee pickers.
    agent: [
        'agents',
        'agent',
        'assignable_agents',
        'chat_agents',
        'trigger_agents',
        'issue_triggers',
        'ci_triggers',
    ],
    // An agent started or stopped working, which moves its teal dot in the
    // panel, on `/agents` and on its own page, and its run there.
    agent_working: [
        'agents',
        'agent',
        'runs',
        'chat_agents',
        'agent_runs',
        'agent_chats',
    ],
    // Something new, read, cleared or restored in the person's activity lines,
    // which the For you page lists beside their todos.
    activity: ['for_you', 'for_you_counts'],
    // Bookmarks live in the shared sidebar prop, on every page.
    bookmark: ['sidebar.bookmarks'],
    // An agent's new name or picture shows wherever the agent does: its lists,
    // task assignees, and conversations. Comments listen for it themselves.
    agent_identity: [
        'agents',
        'agent',
        'assignable_agents',
        'tasks',
        'task',
        'conversations',
        'conversation',
        'messages',
        'chat_agents',
    ],
};

/**
 * Subjects whose reloads never touch form state, so they apply even while the
 * user is typing (for example a reply in the open conversation).
 */
const IMMEDIATE_SUBJECTS = new Set([
    'conversation',
    'conversation_messages',
    'conversation_tasks',
    'conversation_attached_tasks',
    'task_pull_requests',
    'activity',
]);

/**
 * The field that names what a subject's change is about: a run's or a
 * comment's task, the agent that started or stopped working, or the changed
 * record itself.
 */
const SUBJECT_RELATED_ID_KEYS: Partial<Record<string, TRelatedIdKey>> = {
    agent_run: 'task_public_id',
    comment: 'task_public_id',
    agent_working: 'agent_public_id',
};

function relatedIdOf(
    payload: TWorkspaceChangePayload,
): string | null | undefined {
    return payload[SUBJECT_RELATED_ID_KEYS[payload.subject] ?? 'public_id'];
}

/** True when a change is about the record with `publicId`. */
export function isChangeAbout(
    payload: TWorkspaceChangePayload,
    publicId: string,
): boolean {
    return relatedIdOf(payload) === publicId;
}

const subjectListeners = new Map<string, Set<TWorkspaceListener>>();

let pendingPayloads: TWorkspaceChangePayload[] = [];
let currentPageProps: Record<string, unknown> = {};
let focusOutListening = false;
let editingHolds = 0;

/**
 * Props a page loads only on demand (the task page's `agent_chats`, while its
 * chat panel is open), so a change reloads them only once the page has them.
 */
const LOADED_ONLY_PROPS = new Set(['agent_chats', 'attached_tasks']);

function uniqueProps(props: string[]): string[] {
    return [...new Set(props)];
}

/**
 * Keeps the current page's props, which `useWorkspaceRealtime` sets on every
 * page, so a change can reload a prop only when it lists what changed.
 */
export function setWorkspacePageProps(props: Record<string, unknown>): void {
    currentPageProps = props;
}

/** True when the open conversation's "Tasks from this chat" lists the task. */
function listsConversationTask(taskPublicId: string | null): boolean {
    const listed = currentPageProps.conversation_tasks;

    return (
        taskPublicId !== null &&
        Array.isArray(listed) &&
        listed.some(
            (task: { public_id?: unknown }) => task.public_id === taskPublicId,
        )
    );
}

function propsForWorkspaceChange(payload: TWorkspaceChangePayload): string[] {
    const props = propsForWorkspaceSubject(payload.subject).filter(
        (prop) => !LOADED_ONLY_PROPS.has(prop) || prop in currentPageProps,
    );

    return payload.subject === 'task' &&
        listsConversationTask(payload.public_id)
        ? [...props, 'conversation_tasks']
        : props;
}

function propsForWorkspaceSubject(subject: string): string[] {
    const pageProps = SUBJECT_PAGE_PROPS[subject] ?? [];
    const shared: string[] = [];

    if (STACK_SIDEBAR_SUBJECTS.has(subject)) {
        shared.push('sidebar.containers', 'sidebar.status_sets');
    }

    if (BOOKMARK_SUBJECTS.has(subject)) {
        shared.push('sidebar.bookmarks');
    }

    if (subject === 'todo') {
        shared.push('next_todo');
    }

    if (subject === 'conversation') {
        shared.push('inbox_unread_count');
    }

    if (subject === 'activity') {
        shared.push('activity_unread_count');
    }

    return uniqueProps([...shared, ...pageProps]);
}

/**
 * The props a change to `subject` reloads, limited to the ones the current
 * page has, for a visit that should refresh the same data as the broadcast.
 * A dot path such as `sidebar.bookmarks` counts when the page has its top
 * prop.
 */
export function workspaceReloadProps(
    subject: string,
    pageProps: Record<string, unknown>,
): string[] {
    return propsForWorkspaceSubject(subject).filter(
        (prop) => prop.split('.')[0] in pageProps,
    );
}

function shouldHoldReloads(): boolean {
    return editingHolds > 0 || isEditableFocused();
}

/**
 * Holds workspace reloads while a form has unsaved edits, so clicking a
 * button inside it does not swap its data. Call the returned function to
 * release the hold; pending reloads run once nothing holds them.
 *
 * The task sheet holds reloads for as long as it has unsaved edits or an
 * unsent comment (see `useTaskSheetFormState`), so other people's changes to the task, and to the
 * rest of the page, arrive only after the sheet is saved, discarded or closed.
 */
export function holdWorkspaceReloads(): () => void {
    editingHolds += 1;

    let released = false;

    return () => {
        if (released) {
            return;
        }

        released = true;
        editingHolds -= 1;
        flushPendingWorkspaceChangesWhenIdle();
    };
}

function runReload(only: string[]): void {
    if (only.length === 0) {
        return;
    }

    router.reload({ only });
}

/**
 * For data that lives in a component rather than in page props.
 */
export function onWorkspaceChange(
    subject: string,
    listener: TWorkspaceListener,
): () => void {
    const listeners = subjectListeners.get(subject) ?? new Set();

    listeners.add(listener);
    subjectListeners.set(subject, listeners);

    return () => {
        listeners.delete(listener);
    };
}

function notifySubjectListeners(payload: TWorkspaceChangePayload): void {
    subjectListeners.get(payload.subject)?.forEach((listener) => {
        listener(payload);
    });
}

function applyWorkspaceChange(payload: TWorkspaceChangePayload): void {
    notifySubjectListeners(payload);

    runReload(propsForWorkspaceChange(payload));
}

function flushPendingWorkspaceChanges(): void {
    const payloads = pendingPayloads;
    pendingPayloads = [];

    // The last change per subject and record, so a listener filtering on
    // its own record still hears about it.
    const lastPayloadPerRecord = new Map(
        payloads.map((payload) => [
            `${payload.subject}:${relatedIdOf(payload)}`,
            payload,
        ]),
    );

    lastPayloadPerRecord.forEach(notifySubjectListeners);

    runReload(
        uniqueProps(
            payloads.flatMap((payload) => propsForWorkspaceChange(payload)),
        ),
    );
}

function flushPendingWorkspaceChangesWhenIdle(): void {
    window.requestAnimationFrame(() => {
        if (pendingPayloads.length === 0 || shouldHoldReloads()) {
            return;
        }

        document.removeEventListener('focusout', onFocusOut, true);
        focusOutListening = false;
        flushPendingWorkspaceChanges();
    });
}

function onFocusOut(): void {
    flushPendingWorkspaceChangesWhenIdle();
}

function scheduleDeferredWorkspaceChange(
    payload: TWorkspaceChangePayload,
): void {
    pendingPayloads.push(payload);

    if (focusOutListening) {
        return;
    }

    focusOutListening = true;
    document.addEventListener('focusout', onFocusOut, true);
}

export function handleWorkspaceChanged(payload: TWorkspaceChangePayload): void {
    if (shouldHoldReloads() && !IMMEDIATE_SUBJECTS.has(payload.subject)) {
        scheduleDeferredWorkspaceChange(payload);

        return;
    }

    applyWorkspaceChange(payload);
}
