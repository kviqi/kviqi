import type { ReactNode } from 'react';
import { Skeleton } from '@/components/ui/skeleton';
import { UserAvatar } from '@/components/user-avatar';
import type { TStackUserData } from '@/lib/conversation-helpers';
import { cn } from '@/lib/utils';

/** The people whose name or email holds the query. */
export function filterPeople(
    people: TStackUserData[],
    query: string,
): TStackUserData[] {
    const needle = query.trim().toLowerCase();

    if (needle === '') {
        return people;
    }

    return people.filter(
        (person) =>
            person.name.toLowerCase().includes(needle) ||
            person.email.toLowerCase().includes(needle),
    );
}

export interface IPersonPickerOptionProps {
    person: TStackUserData;
    onClick(): void;
    /** Shown on the right: the email, a check, or "Already in". */
    trailing?: ReactNode;
    isSelected?: boolean;
    disabled?: boolean;
}

/** One person in a picker: their tile avatar and name. */
export function PersonPickerOption({
    person,
    onClick,
    trailing,
    isSelected,
    disabled = false,
}: IPersonPickerOptionProps) {
    return (
        <button
            type="button"
            onClick={onClick}
            disabled={disabled}
            aria-pressed={isSelected}
            className={cn(
                'flex min-h-11 w-full items-center gap-2.5 rounded-[7px] px-2 py-1.5 text-left transition-colors hover:bg-muted focus-visible:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none disabled:pointer-events-none',
                isSelected && 'bg-muted',
            )}
        >
            <UserAvatar
                user={person}
                variant="tile"
                className="size-7 rounded-[7px] text-xs"
            />
            <span
                className={cn(
                    'min-w-0 flex-1 truncate text-[14.5px]',
                    isSelected && 'font-semibold',
                    disabled && 'text-muted-foreground',
                )}
            >
                {person.name}
            </span>
            {trailing}
        </button>
    );
}

export interface IPeoplePickerListProps {
    /** Undefined while loading. */
    people: TStackUserData[] | undefined;
    query: string;
    renderPerson(person: TStackUserData): ReactNode;
}

/** The people matching the search, a skeleton while they load, or why none show. */
export function PeoplePickerList({
    people,
    query,
    renderPerson,
}: IPeoplePickerListProps) {
    if (people === undefined) {
        return (
            <div className="space-y-2 py-1" aria-hidden>
                <Skeleton className="h-9 w-full" />
                <Skeleton className="h-9 w-full" />
                <Skeleton className="h-9 w-2/3" />
            </div>
        );
    }

    const matches = filterPeople(people, query);

    if (matches.length === 0) {
        return (
            <p className="px-2 py-4 text-center text-sm text-muted-foreground">
                {people.length === 0
                    ? 'No one else is in your stack yet. Invite people in Settings.'
                    : 'No one matches.'}
            </p>
        );
    }

    return (
        <ul
            aria-label="People"
            className="max-h-72 space-y-0.5 overflow-y-auto"
        >
            {matches.map((person) => (
                <li key={person.email}>{renderPerson(person)}</li>
            ))}
        </ul>
    );
}
