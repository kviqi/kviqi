import { useRef, useState } from 'react';

export interface IStatusNameFieldProps {
    name: string;
    isEditing: boolean;
    onStartEditing(): void;
    onSave(name: string): void;
    onStopEditing(): void;
}

/**
 * A status's name. Click it to rename it in place: Enter or leaving the
 * field saves, Escape puts the old name back.
 */
export function StatusNameField({
    name,
    isEditing,
    onStartEditing,
    onSave,
    onStopEditing,
}: IStatusNameFieldProps) {
    if (isEditing) {
        return (
            <StatusNameInput
                name={name}
                onSave={onSave}
                onStopEditing={onStopEditing}
            />
        );
    }

    return (
        <button
            type="button"
            aria-label={`Rename ${name}`}
            className="min-w-0 truncate rounded-md px-1 text-left text-[14.5px] font-semibold tracking-[0.01em] text-foreground uppercase focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            onClick={onStartEditing}
        >
            {name}
        </button>
    );
}

type TStatusNameInputProps = Pick<
    IStatusNameFieldProps,
    'name' | 'onSave' | 'onStopEditing'
>;

/** Mounts fresh for each rename, so it always starts from the saved name. */
function StatusNameInput({
    name,
    onSave,
    onStopEditing,
}: TStatusNameInputProps) {
    const [draft, setDraft] = useState(name);
    const isCancelling = useRef(false);

    const finish = (): void => {
        if (!isCancelling.current) {
            onSave(draft);
        }

        onStopEditing();
    };

    return (
        <input
            value={draft}
            aria-label={`Name for ${name}`}
            autoFocus
            className="h-8 w-full max-w-48 min-w-0 rounded-md border border-primary bg-background px-2 text-[14.5px] font-semibold tracking-[0.01em] uppercase outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
            onChange={(event) => setDraft(event.target.value)}
            onBlur={finish}
            onKeyDown={(event) => {
                if (event.key === 'Enter') {
                    event.currentTarget.blur();
                }

                if (event.key === 'Escape') {
                    isCancelling.current = true;
                    event.currentTarget.blur();
                }
            }}
        />
    );
}
