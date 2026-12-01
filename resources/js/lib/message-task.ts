type TSidebarContainerData = App.Actions.Container.Data.SidebarContainerData;

/** The longest task title, as `CreateTaskData` allows. */
export const TASK_TITLE_MAX_LENGTH = 255;

const LAST_CONTAINER_STORAGE_KEY = 'message-task-container';

/** Where an escaped Markdown character is parked while the marks are stripped. */
const ESCAPED_CHARACTER_OFFSET = 0xe000;

/**
 * One line of Markdown as plain text: no heading, quote, list or checkbox
 * marker, no emphasis or code marks, links and images as their text, and
 * escaped characters (`\.`, `\*`) as themselves. Escaped characters are moved
 * to the private use area first, so no mark removal touches them.
 */
export function markdownLineToPlainText(line: string): string {
    return line
        .replace(
            /\\([\\`*_{}[\]()#+\-.!|<>~&])/g,
            (_match, character: string) =>
                String.fromCharCode(
                    ESCAPED_CHARACTER_OFFSET + character.charCodeAt(0),
                ),
        )
        .replace(/^\s{0,3}(#{1,6}\s+|>\s*)+/, '')
        .replace(/^\s*([-*+]|\d+[.)])\s+(\[[ xX]\]\s+)?/, '')
        .replace(/!?\[([^\]]*)\]\([^)]*\)/g, '$1')
        .replace(/(\*\*|__|~~|`)/g, '')
        .replace(/(^|\W)[*_]([^*_]+)[*_](?=\W|$)/g, '$1$2')
        .replace(/\s+/g, ' ')
        .trim()
        .replace(/[\ue000-\ue07f]/g, (character) =>
            String.fromCharCode(
                character.charCodeAt(0) - ESCAPED_CHARACTER_OFFSET,
            ),
        );
}

/**
 * A title for a task made from a message: its first line with text, as plain
 * text, cut to the longest title by characters (code points, as the server
 * counts them), so an emoji is never split.
 */
export function messageTaskTitle(body: string): string {
    const firstLine =
        body
            .split('\n')
            .map(markdownLineToPlainText)
            .find((line) => line !== '') ?? '';

    return Array.from(firstLine).slice(0, TASK_TITLE_MAX_LENGTH).join('');
}

/**
 * A plain task in the container, with the title and description you gave;
 * everything else starts empty.
 */
export function messageTaskData(
    containerPublicId: string,
    title: string,
    description: string,
): App.Actions.Task.Data.CreateTaskData {
    return {
        container_public_id: containerPublicId,
        type: 'task',
        title: title.trim(),
        description: description.trim() || null,
        due_date: null,
        status_key: null,
        time_estimate_minutes: null,
        sprint_points: null,
        priority: null,
        roi: null,
        team_key: null,
        assignee_emails: null,
        stakeholder_emails: null,
        tag_public_ids: null,
    };
}

/**
 * The start of some Markdown as one line of plain text, for a short preview.
 */
export function markdownPreview(markdown: string | null): string {
    return (markdown ?? '')
        .split('\n')
        .map(markdownLineToPlainText)
        .filter((line) => line !== '')
        .join(' ');
}

/** The container you last made a task from a message in, if remembered. */
function readLastContainer(): string | null {
    try {
        return window.localStorage.getItem(LAST_CONTAINER_STORAGE_KEY);
    } catch {
        return null;
    }
}

/** Remembers the container, so the next task from a message starts there. */
export function rememberLastContainer(containerPublicId: string): void {
    try {
        window.localStorage.setItem(
            LAST_CONTAINER_STORAGE_KEY,
            containerPublicId,
        );
    } catch {
        // Storage may be full or blocked; the picker then starts at the top.
    }
}

/**
 * The containers to pick from, the one you used last first.
 */
export function orderContainersByLastUsed(
    containers: TSidebarContainerData[],
): TSidebarContainerData[] {
    const lastPublicId = readLastContainer();
    const last = containers.find(
        (container) => container.public_id === lastPublicId,
    );

    if (last === undefined) {
        return containers;
    }

    return [last, ...containers.filter((container) => container !== last)];
}
