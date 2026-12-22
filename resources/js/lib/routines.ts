import type { InertiaLinkProps } from '@inertiajs/react';
import type { TAgentData } from '@/lib/agent-kinds';
import { formatTaskDueDate, localDayOf } from '@/lib/dates';
import { formatRunDay } from '@/lib/format-run-day';
import { joinWords } from '@/lib/join-words';
import { show as showConversation } from '@/routes/inbox';
import { show as showTask } from '@/routes/tasks';

type TRoutineData = App.Actions.Routine.Data.RoutineData;
type TRoutinePermissionsData = App.Actions.Routine.Data.RoutinePermissionsData;
type TRoutineDeliveryData = App.Actions.Routine.Data.RoutineDeliveryData;
type TRoutineAction = App.Enums.RoutineAction;
type TRoutineFrequency = App.Enums.RoutineFrequency;
type TRoutineStatus = App.Enums.RoutineStatus;

/** What the routine sheet edits: a new routine, with every part filled in. */
export type TRoutineForm = Omit<
    App.Actions.Routine.Data.CreateRoutineData,
    'permissions' | 'delivery'
> & {
    permissions: TRoutinePermissionsData;
    delivery: TRoutineDeliveryData;
};

type TRoutineTemplateData = App.Actions.Routine.Data.RoutineTemplateData;

/** What the routine form picks from, as the routines pages send it. */
export interface IRoutineFormOptions {
    agents: TAgentData[];
    containers: App.Actions.Container.Data.ContainerData[];
    conversations: App.Actions.Conversation.Data.ConversationData[];
    /** The templates a new routine can start from; none on a routine's own page. */
    templates: TRoutineTemplateData[];
    /** Whether kviqi has a mailer to send email with. */
    emailAvailable: boolean;
    /** Your own address, which delivering by email starts with. */
    ownEmail: string | null;
}

/** The text fields the sheet keeps as typed and turns into lists when it sends the form. */
export interface IRoutineFormTexts {
    /** Skill names, separated by commas. */
    skills: string;
    /** Addresses an email delivery goes to. */
    addresses: string;
    /** Addresses and `@domain`s the run may email; empty means anyone. */
    recipients: string;
}

export interface IRoutineActionOption {
    action: TRoutineAction;
    label: string;
    description: string;
    /** Comment, Tasks, Statuses and Files act in the scope, so they need one. */
    needsScope: boolean;
}

/** The actions a routine may take besides reading, in the order the sheet lists them. */
export const ROUTINE_ACTIONS: IRoutineActionOption[] = [
    {
        action: 'comment',
        label: 'Comment',
        description:
            'Comments on tasks in its scope. Do it also lets it ask Greptile to review their pull requests',
        needsScope: true,
    },
    {
        action: 'tasks',
        label: 'Tasks',
        description: 'Creates tasks and subtasks in its scope',
        needsScope: true,
    },
    {
        action: 'statuses',
        label: 'Statuses',
        description: 'Changes the status of tasks in its scope',
        needsScope: true,
    },
    {
        action: 'chat',
        label: 'Chat',
        description:
            'Posts in channels you are in, or messages someone in the workspace',
        needsScope: false,
    },
    {
        action: 'files',
        label: 'Files',
        description:
            'Saves Markdown and text files in its scope, or new versions of them',
        needsScope: true,
    },
    {
        action: 'email',
        label: 'Email',
        description:
            'Sends emails it writes itself, to addresses it finds, such as a supplier on an invoice',
        needsScope: false,
    },
];

export const ROUTINE_PERMISSION_LABELS: Record<
    App.Enums.RoutinePermission,
    string
> = {
    off: 'Off',
    ask_first: 'Ask first',
    do_it: 'Do it',
};

export const ROUTINE_FREQUENCY_OPTIONS: {
    value: TRoutineFrequency;
    label: string;
}[] = [
    { value: 'hourly', label: 'Hourly' },
    { value: 'daily', label: 'Daily' },
    { value: 'weekly', label: 'Weekly' },
    { value: 'monthly', label: 'Monthly' },
];

/**
 * The hours an hourly routine may run every: those that divide a day, since it counts from
 * midnight. The server accepts only these.
 */
export const ROUTINE_HOURLY_INTERVALS = [1, 2, 3, 4, 6, 8, 12] as const;

/** ISO weekdays, Monday first, as the schedule stores them. */
export const ROUTINE_WEEKDAYS: { day: number; short: string; long: string }[] =
    [
        { day: 1, short: 'Mon', long: 'Monday' },
        { day: 2, short: 'Tue', long: 'Tuesday' },
        { day: 3, short: 'Wed', long: 'Wednesday' },
        { day: 4, short: 'Thu', long: 'Thursday' },
        { day: 5, short: 'Fri', long: 'Friday' },
        { day: 6, short: 'Sat', long: 'Saturday' },
        { day: 7, short: 'Sun', long: 'Sunday' },
    ];

export const ROUTINE_STATUS_LABELS: Record<TRoutineStatus, string> = {
    active: 'Active',
    paused: 'Paused',
    pending: 'Waiting for approval',
};

export const ROUTINE_STATUS_COLORS: Record<TRoutineStatus, string> = {
    active: 'var(--messages-done)',
    paused: 'var(--warning)',
    pending: 'var(--muted-foreground)',
};

export const ROUTINE_EMAIL_STATUS_LABELS: Record<
    App.Enums.RoutineEmailState,
    string
> = {
    awaiting_approval: 'Waiting for approval',
    queued: 'Sending',
    sending: 'Sending',
    sent: 'Sent',
    failed: 'Failed',
    denied: 'Denied',
};

export const ROUTINE_EMAIL_STATUS_COLORS: Record<
    App.Enums.RoutineEmailState,
    string
> = {
    awaiting_approval: 'var(--warning)',
    queued: 'var(--messages-working)',
    sending: 'var(--messages-working)',
    sent: 'var(--messages-done)',
    failed: 'var(--destructive)',
    denied: 'var(--muted-foreground)',
};

/** The colour that marks Do it, which acts without asking you. */
export const ROUTINE_DO_IT_COLOR = 'var(--warning)';

/** Each change an agent can propose to a routine: its verb, and what approving does. */
export const ROUTINE_CHANGE_PROPOSALS: Record<
    App.Enums.RoutineChangeProposal,
    { verb: string; description: string }
> = {
    update: {
        verb: 'Change',
        description:
            'The changes are made as you, exactly as shown in the approval.',
    },
    pause: {
        verb: 'Pause',
        description: 'It stops running until you resume it.',
    },
    resume: { verb: 'Resume', description: 'It runs on its schedule again.' },
    delete: {
        verb: 'Delete',
        description: 'It never runs again. Its history stays.',
    },
};

/** Where a run answered, or proposed something: its conversation, else its task, else nowhere to link. */
export function runAnswerHref(
    conversationPublicId: string | null,
    taskPublicId: string | null,
): NonNullable<InertiaLinkProps['href']> | null {
    if (conversationPublicId) {
        return showConversation(conversationPublicId);
    }

    return taskPublicId ? showTask(taskPublicId) : null;
}

/** Why email can't be turned on: there is no mailer. */
export const NO_MAILER_TEXT =
    'Email needs a mail server, which kviqi doesn’t have here yet.';

const ALL_OFF: TRoutinePermissionsData = {
    comment: 'off',
    tasks: 'off',
    statuses: 'off',
    chat: 'off',
    email: 'off',
    files: 'off',
};

/** The browser's time zone, which a new routine starts in. */
export function browserTimeZone(): string {
    return Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';
}

/** A blank routine: daily at 08:00 in your time zone, doing nothing but read, answering in your inbox. */
export function newRoutineForm(agentPublicId: string): TRoutineForm {
    return {
        agent_public_id: agentPublicId,
        name: '',
        instructions: '',
        schedule: {
            frequency: 'daily',
            timezone: browserTimeZone(),
            time: '08:00',
            interval: 3,
            days: [1],
            day_of_month: 1,
        },
        container_public_id: null,
        skill_names: [],
        permissions: ALL_OFF,
        delivery: {
            kind: 'inbox',
            conversation: null,
            task: null,
            addresses: null,
        },
        allowed_recipients: null,
    };
}

/** The agent a new routine starts with: the one asked for when you may run it, else your first. */
export function startingAgentPublicId(
    agents: TAgentData[],
    wanted: string | null,
): string {
    return agents.some((agent) => agent.public_id === wanted)
        ? (wanted as string)
        : (agents[0]?.public_id ?? '');
}

/** A routine's agent when you may no longer run it, so the sheet can still name it. */
export function unavailableRoutineAgent(
    routine: TRoutineData | null,
    agents: TAgentData[],
): App.Actions.Routine.Data.RoutineAgentData | null {
    if (
        routine === null ||
        agents.some((agent) => agent.public_id === routine.agent.public_id)
    ) {
        return null;
    }

    return routine.agent;
}

/** A routine as the sheet edits it; the schedule fields its frequency leaves out get defaults. */
export function routineForm(routine: TRoutineData): TRoutineForm {
    const blank = newRoutineForm(routine.agent.public_id);

    return {
        ...blank,
        name: routine.name,
        instructions: routine.instructions,
        schedule: {
            frequency: routine.schedule.frequency,
            timezone: routine.schedule.timezone,
            time: routine.schedule.time ?? blank.schedule.time,
            interval: routine.schedule.interval ?? blank.schedule.interval,
            days: routine.schedule.days ?? blank.schedule.days,
            day_of_month:
                routine.schedule.day_of_month ?? blank.schedule.day_of_month,
        },
        container_public_id: routine.scope?.public_id ?? null,
        skill_names: routine.skill_names,
        permissions: routine.permissions,
        delivery: routine.delivery,
        allowed_recipients: routine.allowed_recipients,
    };
}

/** "release-notes, weekly-status" or "a@x.dk b@y.dk" as a list, without repeats. */
export function parseTextList(text: string): string[] {
    return [
        ...new Set(
            text
                .split(/[,;\s]+/)
                .map((item) => item.trim())
                .filter((item) => item !== ''),
        ),
    ];
}

/** The texts the sheet starts with, from the form as it is. */
export function routineFormTexts(
    form: TRoutineForm,
    ownEmail: string | null,
): IRoutineFormTexts {
    return {
        skills: form.skill_names.join(', '),
        addresses: (
            form.delivery.addresses ?? (ownEmail ? [ownEmail] : [])
        ).join(', '),
        recipients: (form.allowed_recipients ?? []).join(', '),
    };
}

/**
 * The form as the server takes it: the texts as typed become lists, and no
 * allowed recipients means anyone. The server keeps only the schedule and
 * delivery fields their kinds use.
 */
export function routinePayload(
    form: TRoutineForm,
    texts: IRoutineFormTexts,
): TRoutineForm {
    const recipients = parseTextList(texts.recipients);

    return {
        ...form,
        skill_names: parseTextList(texts.skills),
        delivery: {
            ...form.delivery,
            addresses:
                form.delivery.kind === 'email'
                    ? parseTextList(texts.addresses)
                    : null,
        },
        allowed_recipients: recipients.length > 0 ? recipients : null,
    };
}

/**
 * A form started from a template: its name, instructions, skills, schedule, permissions and
 * delivery kind, in your time zone. Email delivery falls back to inbox when no mailer is set up.
 */
export function withRoutineTemplate(
    form: TRoutineForm,
    template: TRoutineTemplateData,
    emailAvailable = true,
): TRoutineForm {
    const deliveryKind =
        template.delivery_kind === 'email' && !emailAvailable
            ? 'inbox'
            : template.delivery_kind;

    return {
        ...form,
        name: template.name,
        instructions: template.instructions,
        skill_names: template.skill_names,
        schedule: {
            ...form.schedule,
            frequency: template.frequency,
            time: template.time,
            days: template.days.length > 0 ? template.days : form.schedule.days,
        },
        permissions: { ...template.permissions },
        delivery: {
            ...form.delivery,
            kind: deliveryKind,
        },
    };
}

/** Short label of a template's main output, for template cards and pickers. */
export function routineTemplateOutputLabel(
    template: TRoutineTemplateData,
): string {
    if (template.delivery_kind === 'email') {
        return 'Email';
    }

    if (template.delivery_kind === 'channel') {
        return 'Chat';
    }

    if (template.delivery_kind === 'task') {
        return 'Task comment';
    }

    const actions = allowedRoutineActions(template.permissions);

    if (actions.length === 1) {
        switch (actions[0].action) {
            case 'files':
                return 'Saves to Files';
            case 'tasks':
                return 'Proposes tasks';
            case 'comment':
                return 'Proposes comments';
            case 'statuses':
                return 'Updates statuses';
            case 'chat':
                return 'Posts to chat';
            case 'email':
                return 'Sends emails';
        }
    }

    if (actions.length > 1) {
        return actions.map(({ label }) => label).join(', ');
    }

    return 'Inbox';
}

/** Every action that needs a scope turned off, for when the scope is cleared. */
export function withoutScopedActions(
    permissions: TRoutinePermissionsData,
): TRoutinePermissionsData {
    return ROUTINE_ACTIONS.reduce(
        (next, { action, needsScope }) =>
            needsScope ? { ...next, [action]: 'off' } : next,
        permissions,
    );
}

/** The actions a routine may take besides reading, in the sheet's order. */
export function allowedRoutineActions(
    permissions: TRoutinePermissionsData,
): IRoutineActionOption[] {
    return ROUTINE_ACTIONS.filter(
        ({ action }) => permissions[action] !== 'off',
    );
}

/** The actions a routine may take, in words: "Comment (ask first), Chat (do it)", or "Only reads". */
export function routinePermissionsText(
    permissions: TRoutinePermissionsData,
): string {
    const allowed = allowedRoutineActions(permissions).map(
        ({ action, label }) =>
            `${label} (${ROUTINE_PERMISSION_LABELS[permissions[action]].toLowerCase()})`,
    );

    return allowed.length === 0 ? 'Only reads' : allowed.join(', ');
}

/** Where a routine's answer goes, in words. */
export function routineDeliveryText(routine: TRoutineData): string {
    if (routine.delivery.kind === 'inbox') {
        return routine.is_own ? 'Your inbox' : 'Its owner’s inbox';
    }

    if (routine.delivery.kind === 'email') {
        return routine.delivery_target_name ?? 'Email';
    }

    const noun = routine.delivery.kind === 'task' ? 'A task' : 'A chat';

    return routine.delivery_target_name ?? `${noun} you can’t see`;
}

/**
 * A run time by day and clock: "Today 08:00", "Tomorrow 08:00", "Fri 08:00"
 * within a week, or "Nov 28 08:00". Before hydration (`now` is null) the day
 * is the plain date.
 */
export function formatRoutineTime(timestamp: string, now: Date | null): string {
    const clock = new Date(timestamp).toLocaleTimeString(undefined, {
        hour: '2-digit',
        minute: '2-digit',
    });
    const isPast = now !== null && new Date(timestamp) < now;
    const day = isPast
        ? formatRunDay(timestamp, now)
        : formatTaskDueDate(localDayOf(timestamp), now);

    return `${day} ${clock}`;
}

/** Whether the viewer can pause this routine: its owner or a stack admin, while it runs. */
export function canPauseRoutine(routine: TRoutineData): boolean {
    return routine.status === 'active' && routine.can_manage;
}

/** Whether the viewer can resume this routine: only its owner, while it is paused. */
export function canResumeRoutine(routine: TRoutineData): boolean {
    return routine.status === 'paused' && routine.can_edit;
}

/**
 * The first error for a field or any field under it, such as `schedule` for
 * `schedule.time`, leaving out fields shown elsewhere.
 */
export function firstError(
    errors: Record<string, string | undefined>,
    prefix: string,
    except: string[] = [],
): string | undefined {
    return (
        errors[prefix] ??
        Object.entries(errors).find(
            ([key, message]) =>
                key.startsWith(`${prefix}.`) &&
                !except.includes(key) &&
                message !== undefined,
        )?.[1]
    );
}

const CHANGED_FIELD_LABELS: Record<string, string> = {
    agent_id: 'agent',
    container_id: 'scope',
    name: 'name',
    instructions: 'instructions',
    skill_names: 'skills',
    schedule: 'schedule',
    permissions: 'May do',
    delivery: 'Delivers to',
    allowed_recipients: 'allowed recipients',
};

/** "Turned Comment and Chat to Do it", for the actions a change set to Do it. */
function doItText(actions: TRoutineAction[] | null): string | null {
    if (!actions || actions.length === 0) {
        return null;
    }

    const labels = actions.map(
        (action) =>
            ROUTINE_ACTIONS.find((option) => option.action === action)?.label ??
            action,
    );

    return `Turned ${joinWords(labels)} to Do it.`;
}

/** What a change did, without who or when: "changed the schedule and May do". */
function changeSummary(
    change: App.Actions.Routine.Data.RoutineChangeData,
): string {
    switch (change.change) {
        case 'created':
            return 'made it';
        case 'updated':
            return change.fields && change.fields.length > 0
                ? `changed ${joinWords(change.fields.map((field) => CHANGED_FIELD_LABELS[field] ?? field))}`
                : 'changed it';
        case 'paused':
            return change.reason ? `paused it. ${change.reason}` : 'paused it';
        case 'resumed':
            return 'resumed it';
        case 'deleted':
            return 'deleted it';
        case 'ran_now':
            return 'ran it now';
    }
}

/** One line of a routine's change log, without who or when: "changed May do. Turned Comment to Do it." */
export function routineChangeText(
    change: App.Actions.Routine.Data.RoutineChangeData,
): string {
    const summary = changeSummary(change);
    const doIt = doItText(change.do_it);

    return doIt === null ? summary : `${summary}. ${doIt}`;
}
