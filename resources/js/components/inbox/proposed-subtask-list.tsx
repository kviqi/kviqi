import { ProposedSubtaskItem } from '@/components/inbox/proposed-subtask-item';
import { cn } from '@/lib/utils';

export interface IProposedSubtaskListProps {
    subtasks: App.Actions.AgentApproval.Data.AgentApprovalSubtaskData[];
    className?: string;
}

export function ProposedSubtaskList({
    subtasks,
    className,
}: IProposedSubtaskListProps) {
    return (
        <ol className={cn('list-decimal space-y-3 pl-5', className)}>
            {subtasks.map((subtask, index) => (
                <ProposedSubtaskItem
                    key={`${index}-${subtask.title}`}
                    title={subtask.title}
                    description={subtask.description}
                />
            ))}
        </ol>
    );
}
