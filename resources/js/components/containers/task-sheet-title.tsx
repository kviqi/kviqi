import { useEffect, useRef, useState } from 'react';

const TITLE_TEXT_CLASS = 'text-2xl leading-[1.25] font-bold text-foreground';

export interface ITaskSheetTitleProps {
    title: string;
    titleId?: string;
    onTitleChange(title: string): void;
}

/**
 * The task title; click it to edit. Enter or leaving the field keeps the
 * edit, Escape drops it, and an empty title falls back to the old one.
 */
export function TaskSheetTitle({
    title,
    titleId,
    onTitleChange,
}: ITaskSheetTitleProps) {
    const [isEditing, setIsEditing] = useState(false);
    const [draft, setDraft] = useState(title);
    const inputRef = useRef<HTMLInputElement>(null);

    useEffect(() => {
        if (isEditing) {
            inputRef.current?.focus();
            inputRef.current?.select();
        }
    }, [isEditing]);

    const handleCommit = (): void => {
        const trimmedTitle = draft.trim();

        if (trimmedTitle) {
            onTitleChange(trimmedTitle);
        }

        setIsEditing(false);
    };

    if (isEditing) {
        return (
            <input
                ref={inputRef}
                id={titleId}
                aria-label="Task title"
                value={draft}
                onChange={(event) => setDraft(event.target.value)}
                onBlur={handleCommit}
                onKeyDown={(event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        handleCommit();
                    }

                    if (event.key === 'Escape') {
                        setIsEditing(false);
                    }
                }}
                className={`-mx-2 w-[calc(100%+1rem)] rounded-[7px] border border-border bg-background px-2 py-0.5 outline-none focus-visible:ring-2 focus-visible:ring-ring ${TITLE_TEXT_CLASS}`}
            />
        );
    }

    return (
        <button
            type="button"
            onClick={() => {
                setDraft(title);
                setIsEditing(true);
            }}
            title="Edit title"
            className="-mx-2 block w-[calc(100%+1rem)] rounded-[7px] px-2 py-0.5 text-left transition-colors hover:bg-muted/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <h2 id={titleId} className={TITLE_TEXT_CLASS}>
                {title}
            </h2>
        </button>
    );
}
