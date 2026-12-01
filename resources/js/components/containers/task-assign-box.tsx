import { usePage } from '@inertiajs/react';
import { TaskAssignAgentItems } from '@/components/containers/task-assign-agent-items';
import {
    AssignedAvatarStack,
    AssigneeMenuItem,
    assigneeSummary,
    sortEligibleUsers,
    UnassignedTile,
} from '@/components/containers/task-assign-box-parts';
import type {
    TContainerMemberData,
    TContainerTaskData,
} from '@/components/containers/types';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { UserAvatar } from '@/components/user-avatar';
import { toggleTaskAssignee } from '@/lib/task-assignee-toggle';
import { cn } from '@/lib/utils';
import type { User } from '@/types';

export interface ITaskAssignBoxProps {
    task: TContainerTaskData;
    containerPublicId: string;
    eligibleUsers: TContainerMemberData[];
    currentUser: User;
    /** Show the first assignee's name (or "Unassigned") beside the avatars, from `sm` up. */
    showName?: boolean;
    /** A bordered chip with the name always shown, so the whole chip opens the menu. */
    chip?: boolean;
}

export function TaskAssignBox({
    task,
    containerPublicId,
    eligibleUsers,
    currentUser,
    showName = false,
    chip = false,
}: ITaskAssignBoxProps) {
    const { assignable_agents: assignableAgents } = usePage().props;
    const agentOptions = [
        ...assignableAgents,
        ...task.assignees.filter(
            (assignee) =>
                assignee.is_agent &&
                !assignableAgents.some(
                    (agent) => agent.email === assignee.email,
                ),
        ),
    ];
    const assignedEmails = new Set(
        task.assignees.map((assignee) => assignee.email),
    );
    const handleToggleAssignee = (email: string, planFirst?: boolean): void =>
        toggleTaskAssignee(task, containerPublicId, email, planFirst);
    const sortedUsers = sortEligibleUsers(eligibleUsers, currentUser.email);
    const avatarClassName = 'size-6';

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    className={cn(
                        'inline-flex min-w-0 shrink-0 items-center gap-[7px] rounded-lg p-0.5 text-[13.5px] text-foreground/80 transition-colors outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring',
                        showName && 'pr-1.5',
                        chip &&
                            'h-7 max-w-full shrink gap-1 rounded-[7px] border border-border p-px pr-2.5 text-[13px] text-foreground',
                    )}
                    aria-label={`Assign users to ${task.title}`}
                    onClick={(event) => event.stopPropagation()}
                >
                    {task.assignees.length > 0 ? (
                        <AssignedAvatarStack
                            people={task.assignees}
                            avatarClassName={avatarClassName}
                            currentUser={currentUser}
                        />
                    ) : (
                        <UnassignedTile className={avatarClassName} />
                    )}
                    {showName || chip ? (
                        <span
                            className={cn(
                                'truncate',
                                !chip && 'hidden sm:inline',
                                task.assignees.length === 0 &&
                                    'text-muted-foreground',
                            )}
                        >
                            {assigneeSummary(task.assignees, currentUser)}
                        </span>
                    ) : null}
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="w-56">
                {sortedUsers.map((user) => (
                    <AssigneeMenuItem
                        key={user.email}
                        name={user.name}
                        icon={
                            <UserAvatar
                                user={user}
                                variant="tile"
                                className="size-6 rounded-md text-[11px]"
                            />
                        }
                        isAssigned={assignedEmails.has(user.email)}
                        onSelect={() => handleToggleAssignee(user.email)}
                    />
                ))}
                <TaskAssignAgentItems
                    agents={agentOptions}
                    assignedEmails={assignedEmails}
                    onToggle={handleToggleAssignee}
                />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
