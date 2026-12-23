import { isGroupMention } from '@/lib/group-mentions';

/** The `@query` right before the cursor, at the start or after a space. */
const MENTION_AT_CURSOR = /(?:^|\s)@([^\s@]*)$/;

/** A text and where its cursor sits. */
export interface ITextAtCursor {
    text: string;
    cursor: number;
}

/** What is typed after the `@` before the cursor, or null when none is. */
export function mentionQueryAt({ text, cursor }: ITextAtCursor): string | null {
    const match = text.slice(0, cursor).match(MENTION_AT_CURSOR);

    return match ? match[1] : null;
}

/**
 * The first `max` people whose name contains the query, then every matching
 * group tag. Groups sit at the end and stay listed when the people fill `max`.
 */
export function matchingMentions<
    TCandidate extends { name: string; email: string },
>(candidates: TCandidate[], query: string | null, max: number): TCandidate[] {
    if (query === null) {
        return [];
    }

    const needle = query.toLowerCase();
    const matches = candidates.filter((candidate) =>
        candidate.name.toLowerCase().includes(needle),
    );
    const groups = matches.filter((candidate) => isGroupMention(candidate));
    const people = matches.filter((candidate) => !isGroupMention(candidate));

    return [...people.slice(0, max), ...groups];
}

/**
 * Replaces the `@query` before the cursor with `@Name ` and puts the cursor
 * after it; null when no `@` is being typed.
 */
export function insertMention(
    at: ITextAtCursor,
    name: string,
): ITextAtCursor | null {
    const query = mentionQueryAt(at);

    if (query === null) {
        return null;
    }

    const start = at.cursor - query.length - 1;
    const mention = `@${name} `;

    return {
        text: `${at.text.slice(0, start)}${mention}${at.text.slice(at.cursor)}`,
        cursor: start + mention.length,
    };
}

/** Types an `@` at the cursor, after a space when it follows a word. */
export function insertAtSign({ text, cursor }: ITextAtCursor): ITextAtCursor {
    const needsSpace = cursor > 0 && !/\s/.test(text[cursor - 1] ?? '');
    const insert = needsSpace ? ' @' : '@';

    return {
        text: `${text.slice(0, cursor)}${insert}${text.slice(cursor)}`,
        cursor: cursor + insert.length,
    };
}

/** The id of a list option, for the text box's `aria-activedescendant`. */
export function mentionOptionId(listId: string, index: number): string {
    return `${listId}-option-${index}`;
}

/** Writes into a text box whose text a form owns, and places the cursor. */
export function writeIntoTextarea(
    textarea: HTMLTextAreaElement,
    { text, cursor }: ITextAtCursor,
): void {
    textarea.value = text;
    textarea.focus();
    textarea.setSelectionRange(cursor, cursor);
}
