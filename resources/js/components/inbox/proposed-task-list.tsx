import { markdownPreview } from '@/lib/message-task';
import { cn } from '@/lib/utils';

export interface IProposedTaskListProps {
    tasks: App.Actions.AgentApproval.Data.AgentApprovalSubtaskData[];
    /** Once decided, the proposal fades back. */
    isMuted?: boolean;
}

/**
 * The tasks a proposal would create: each title, with the start of its
 * description.
 */
export function ProposedTaskList({
    tasks,
    isMuted = false,
}: IProposedTaskListProps) {
    return (
        <ul
            className={cn(
                'divide-y divide-border px-3.5 py-1.5',
                isMuted && 'opacity-70',
            )}
        >
            {tasks.map((task, index) => {
                const preview = markdownPreview(task.description);

                return (
                    <li key={`${index}-${task.title}`} className="py-1.5">
                        <p className="text-sm text-foreground">{task.title}</p>
                        {preview !== '' ? (
                            <p className="line-clamp-1 text-xs text-muted-foreground">
                                {preview}
                            </p>
                        ) : null}
                    </li>
                );
            })}
        </ul>
    );
}
