import { useMemo, useRef, useState } from 'react';
import type { RefObject } from 'react';
import type {
    TContainerMemberData,
    TTaskAssigneeData,
} from '@/components/containers/types';
import { useMentionAtCursor } from '@/hooks/use-mention-at-cursor';
import type { IUseMentionAtCursorReturn } from '@/hooks/use-mention-at-cursor';
import { useMentionCandidates } from '@/hooks/use-mention-candidates';
import { isGroupMention } from '@/lib/group-mentions';
import type { TTaskCommentData } from '@/lib/task-comment-helpers';

const MAX_SUGGESTIONS = 6;

export interface IUseTaskCommentDraftReturn {
    textareaRef: RefObject<HTMLTextAreaElement | null>;
    body: string;
    mentionEmails: string[];
    /** The @ list: who matches, the picked one, and Mention (`start`). */
    mention: IUseMentionAtCursorReturn<TTaskAssigneeData>;
    changeBody(value: string): void;
    reset(): void;
}

/**
 * A comment being written: its text, the people and agents it mentions, and
 * the mention list for the @ before the cursor.
 */
export function useTaskCommentDraft(
    members: TContainerMemberData[],
    initialBody: string,
    initialMentions: TTaskCommentData['mentions'],
): IUseTaskCommentDraftReturn {
    const textareaRef = useRef<HTMLTextAreaElement>(null);
    const [body, setBody] = useState(initialBody);
    const [mentionEmails, setMentionEmails] = useState<string[]>(() =>
        initialMentions.map((mention) => mention.email),
    );
    const candidates = useMentionCandidates(members);

    const mention = useMentionAtCursor({
        textareaRef,
        candidates,
        maxSuggestions: MAX_SUGGESTIONS,
        writeText: ({ text, cursor }) => {
            setBody(text);
            window.requestAnimationFrame(() => {
                textareaRef.current?.focus();
                textareaRef.current?.setSelectionRange(cursor, cursor);
            });
        },
        onSelect: (member) => {
            // A group tag is read from the text by the server, not sent as a person.
            if (isGroupMention(member)) {
                return;
            }

            setMentionEmails((current) =>
                current.includes(member.email)
                    ? current
                    : [...current, member.email],
            );
        },
    });

    const namesByEmail = useMemo(
        () =>
            new Map(
                [...initialMentions, ...candidates].map((item) => [
                    item.email,
                    item.name,
                ]),
            ),
        [candidates, initialMentions],
    );

    const changeBody = (value: string): void => {
        setBody(value);
        setMentionEmails((current) =>
            current.filter((email) => {
                const name = namesByEmail.get(email);

                return name !== undefined && value.includes(`@${name}`);
            }),
        );
        mention.sync({
            text: value,
            cursor: textareaRef.current?.selectionStart ?? value.length,
        });
    };

    const reset = (): void => {
        setBody('');
        setMentionEmails([]);
        mention.close();
    };

    return {
        textareaRef,
        body,
        mentionEmails,
        mention,
        changeBody,
        reset,
    };
}
