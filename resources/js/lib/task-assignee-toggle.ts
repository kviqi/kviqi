import { router } from '@inertiajs/react';
import type { TContainerTaskData } from '@/components/containers/types';
import { taskListVisitOptions } from '@/lib/container-task-board-query';
import { sync as syncAssignees } from '@/routes/tasks/assignees';

/**
 * Adds someone to a task's assignees, or removes them when already assigned.
 * `planFirst` says whether a coding agent being assigned plans first; left
 * out, it follows the agent's own setting.
 */
export function toggleTaskAssignee(
    task: TContainerTaskData,
    containerPublicId: string,
    email: string,
    planFirst?: boolean,
): void {
    const currentEmails = task.assignees.map((assignee) => assignee.email);
    const nextAssigneeEmails = currentEmails.includes(email)
        ? currentEmails.filter((assigneeEmail) => assigneeEmail !== email)
        : [...currentEmails, email];

    router.visit(syncAssignees({ task: task.public_id }), {
        method: 'patch',
        data: {
            container_public_id: containerPublicId,
            assignee_emails: nextAssigneeEmails,
            ...(planFirst === undefined ? {} : { plan_first: planFirst }),
        },
        // A saved view can filter by assignee, so the status sums can change too.
        ...taskListVisitOptions({
            success: 'Assignees updated',
            error: 'Could not update assignees',
        }),
    });
}
