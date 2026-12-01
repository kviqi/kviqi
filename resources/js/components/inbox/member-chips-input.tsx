import { X } from 'lucide-react';
import type { KeyboardEvent } from 'react';
import type { TStackUserData } from '@/lib/conversation-helpers';

export interface IMemberChipsInputProps {
    selected: TStackUserData[];
    query: string;
    onQueryChange(query: string): void;
    onRemove(person: TStackUserData): void;
}

/**
 * The people picked so far as chips, then a field to find someone else.
 * Backspace in the empty field takes the last chip away.
 */
export function MemberChipsInput({
    selected,
    query,
    onQueryChange,
    onRemove,
}: IMemberChipsInputProps) {
    const handleKeyDown = (event: KeyboardEvent<HTMLInputElement>): void => {
        const last = selected.at(-1);

        if (event.key === 'Backspace' && query === '' && last) {
            onRemove(last);
        }

        if (event.key === 'Enter') {
            event.preventDefault();
        }
    };

    return (
        <div className="flex min-h-11 flex-wrap items-center gap-1.5 rounded-lg border border-input px-2 py-1.5 shadow-xs focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50 sm:min-h-[38px]">
            {selected.map((person) => (
                <button
                    key={person.email}
                    type="button"
                    onClick={() => onRemove(person)}
                    aria-label={`Remove ${person.name}`}
                    className="inline-flex items-center gap-1 rounded-md bg-muted px-2 py-0.5 text-[13.5px] hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                >
                    {person.name}
                    <X className="size-3.5" aria-hidden />
                </button>
            ))}
            <input
                type="search"
                value={query}
                onChange={(event) => onQueryChange(event.target.value)}
                onKeyDown={handleKeyDown}
                aria-label="Add someone"
                placeholder="Add someone"
                autoFocus
                autoComplete="off"
                className="min-w-24 flex-1 bg-transparent text-sm outline-none placeholder:text-muted-foreground"
            />
        </div>
    );
}
