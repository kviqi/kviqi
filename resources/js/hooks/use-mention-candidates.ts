import { usePage } from '@inertiajs/react';
import { useMemo } from 'react';
import type {
    TContainerMemberData,
    TTaskAssigneeData,
} from '@/components/containers/types';
import { TASK_GROUP_MENTIONS } from '@/lib/group-mentions';

/**
 * Everyone who can be @-mentioned in a comment: the container's members
 * plus the agents the current user may start, without duplicate emails,
 * and then the group tags `@everyone`, `@assignees` and `@watchers`.
 */
export function useMentionCandidates(
    members: TContainerMemberData[],
): TTaskAssigneeData[] {
    const { assignable_agents: assignableAgents } = usePage().props;

    return useMemo(() => {
        const agentEmails = new Set(
            assignableAgents.map((agent) => agent.email),
        );

        return [
            ...members
                .filter((member) => !agentEmails.has(member.email))
                .map((member) => ({
                    ...member,
                    is_agent: false,
                    avatar_emoji: null,
                })),
            ...assignableAgents,
            ...TASK_GROUP_MENTIONS.map((group) => ({
                name: group.name,
                email: group.email,
                is_agent: false,
                avatar_emoji: null,
            })),
        ];
    }, [members, assignableAgents]);
}
