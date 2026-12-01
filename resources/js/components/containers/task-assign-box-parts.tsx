import { Check } from 'lucide-react';
import type { ReactNode } from 'react';
import type {
    TContainerMemberData,
    TContainerTaskData,
} from '@/components/containers/types';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { UserAvatar } from '@/components/user-avatar';
import { cn } from '@/lib/utils';
import type { User } from '@/types';

interface IAssigneeMenuItemProps {
    name: string;
    icon: ReactNode;
    isAssigned: boolean;
    onSelect(): void;
}

export function AssigneeMenuItem({
    name,
    icon,
    isAssigned,
    onSelect,
}: IAssigneeMenuItemProps) {
    return (
        <DropdownMenuItem onSelect={onSelect}>
            {icon}
            <span className="flex-1 truncate">{name}</span>
            {isAssigned ? (
                <Check className="h-4 w-4 text-muted-foreground" />
            ) : null}
        </DropdownMenuItem>
    );
}

interface IAssignedAvatarStackProps {
    /** Assignees or members; agents show their emoji. */
    people: { name: string; email: string; avatar_emoji?: string | null }[];
    /** Size (and any other look) of each tile. */
    avatarClassName: string;
    /** Their own avatar picture is shown for the signed-in user. */
    currentUser?: User | null;
    /** Tiles shown before "+N". */
    max?: number;
    /** The ring that separates the tiles; match the surface they sit on. */
    ringClassName?: string;
}

/** Up to `max` people as overlapping tiles, then "+N". */
export function AssignedAvatarStack({
    people,
    avatarClassName,
    currentUser = null,
    max = 3,
    ringClassName = 'ring-background',
}: IAssignedAvatarStackProps) {
    const visiblePeople = people.slice(0, max);
    const overflowCount = people.length - visiblePeople.length;

    return (
        <span className="flex items-center -space-x-1.5">
            {visiblePeople.map((person) => (
                <UserAvatar
                    key={person.email}
                    user={person}
                    variant="tile"
                    avatarUrl={
                        person.email === currentUser?.email
                            ? currentUser.avatar
                            : undefined
                    }
                    className={cn(
                        'rounded-md text-[11px] ring-2',
                        ringClassName,
                        avatarClassName,
                    )}
                />
            ))}
            {overflowCount > 0 ? (
                <span
                    className={cn(
                        'flex items-center justify-center rounded-md bg-muted text-[11px] font-semibold text-muted-foreground ring-2',
                        ringClassName,
                        avatarClassName,
                    )}
                >
                    +{overflowCount}
                </span>
            ) : null}
        </span>
    );
}

/** The dashed empty tile shown when nobody is assigned. */
export function UnassignedTile({ className }: { className: string }) {
    return (
        <span
            aria-hidden
            className={cn(
                'block shrink-0 rounded-md border-[1.5px] border-dashed border-muted-foreground/40',
                className,
            )}
        />
    );
}

/** "Anna", "Anna +1", or "You" for the signed-in user. */
export function assigneeSummary(
    assignees: TContainerTaskData['assignees'],
    currentUser: User | null,
): string {
    if (assignees.length === 0) {
        return 'Unassigned';
    }

    const [first] = assignees;
    const firstName =
        first.email === currentUser?.email ? 'You' : first.name.split(' ')[0];

    return assignees.length > 1
        ? `${firstName} +${assignees.length - 1}`
        : firstName;
}

export function sortEligibleUsers(
    users: TContainerMemberData[],
    currentUserEmail: string,
): TContainerMemberData[] {
    return [...users].sort((left, right) => {
        if (left.email === currentUserEmail) {
            return -1;
        }

        if (right.email === currentUserEmail) {
            return 1;
        }

        return left.name.localeCompare(right.name);
    });
}
