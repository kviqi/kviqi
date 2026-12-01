import { useId, useState } from 'react';
import type { KeyboardEvent, RefObject } from 'react';
import {
    insertAtSign,
    insertMention,
    matchingMentions,
    mentionOptionId,
    mentionQueryAt,
} from '@/lib/mention-at-cursor';
import type { ITextAtCursor } from '@/lib/mention-at-cursor';

export interface IUseMentionAtCursorOptions<TCandidate> {
    textareaRef: RefObject<HTMLTextAreaElement | null>;
    candidates: TCandidate[];
    maxSuggestions: number;
    /**
     * Writes the new text and places the cursor. By default it writes into
     * the text box itself, for a box whose text a form owns.
     */
    writeText?(next: ITextAtCursor): void;
    /** After a pick is written, such as to remember who was mentioned. */
    onSelect?(candidate: TCandidate): void;
}

export interface IUseMentionAtCursorReturn<TCandidate> {
    listId: string;
    suggestions: TCandidate[];
    activeIndex: number;
    /** Reads the `@` before the cursor; by default from the text box. */
    sync(at?: ITextAtCursor): void;
    select(candidate: TCandidate): void;
    /** Types an `@` at the cursor, which opens the list. */
    start(): void;
    close(): void;
    /** Arrows, Enter, Tab and Escape while the list is open; true when used. */
    handleKeyDown(event: KeyboardEvent<HTMLTextAreaElement>): boolean;
    /** For the text box: the list it controls and its picked option. */
    textareaProps: {
        'aria-controls'?: string;
        'aria-activedescendant'?: string;
    };
}

function writeIntoTextarea(
    textarea: HTMLTextAreaElement,
    { text, cursor }: ITextAtCursor,
): void {
    textarea.value = text;
    textarea.focus();
    textarea.setSelectionRange(cursor, cursor);
}

/**
 * The `@` list of a text box: who matches the `@name` before the cursor,
 * which one the arrows picked, and writing the pick into the text. Task
 * comments and Messages share it, each with its own list.
 */
export function useMentionAtCursor<
    TCandidate extends { email: string; name: string },
>({
    textareaRef,
    candidates,
    maxSuggestions,
    writeText,
    onSelect,
}: IUseMentionAtCursorOptions<TCandidate>): IUseMentionAtCursorReturn<TCandidate> {
    const listId = useId();
    const [query, setQuery] = useState<string | null>(null);
    const [activeIndex, setActiveIndex] = useState(0);
    const suggestions = matchingMentions(candidates, query, maxSuggestions);
    const isOpen = suggestions.length > 0;

    const currentText = (): ITextAtCursor | null => {
        const textarea = textareaRef.current;

        return textarea
            ? { text: textarea.value, cursor: textarea.selectionStart }
            : null;
    };

    const write = (next: ITextAtCursor): void => {
        if (writeText) {
            writeText(next);
        } else if (textareaRef.current) {
            writeIntoTextarea(textareaRef.current, next);
        }
    };

    const sync = (at: ITextAtCursor | null = currentText()): void => {
        setQuery(at ? mentionQueryAt(at) : null);
        setActiveIndex(0);
    };

    const select = (candidate: TCandidate): void => {
        const current = currentText();
        const next = current ? insertMention(current, candidate.name) : null;

        if (!next) {
            return;
        }

        write(next);
        setQuery(null);
        onSelect?.(candidate);
    };

    const start = (): void => {
        const current = currentText() ?? { text: '', cursor: 0 };
        const next = insertAtSign(current);
        write(next);
        sync(next);
    };

    const handleKeyDown = (
        event: KeyboardEvent<HTMLTextAreaElement>,
    ): boolean => {
        if (!isOpen || event.nativeEvent.isComposing) {
            return false;
        }

        const count = suggestions.length;
        const picked = suggestions[activeIndex] ?? suggestions[0];
        const moves: Record<string, () => void> = {
            ArrowDown: () => setActiveIndex((activeIndex + 1) % count),
            ArrowUp: () => setActiveIndex((activeIndex - 1 + count) % count),
            Enter: () => select(picked),
            Tab: () => select(picked),
            Escape: () => setQuery(null),
        };
        const move = moves[event.key];

        if (!move) {
            return false;
        }

        event.preventDefault();
        move();

        return true;
    };

    return {
        listId,
        suggestions,
        activeIndex,
        sync,
        select,
        start,
        close: () => setQuery(null),
        handleKeyDown,
        textareaProps: isOpen
            ? {
                  'aria-controls': listId,
                  'aria-activedescendant': mentionOptionId(listId, activeIndex),
              }
            : {},
    };
}
