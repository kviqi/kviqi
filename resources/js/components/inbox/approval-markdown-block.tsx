import { useState } from 'react';
import { TaskDescriptionView } from '@/components/containers/task-description-view';
import { RoutineExpandButton } from '@/components/routines/routine-expand-button';
import { cn } from '@/lib/utils';

export interface IApprovalMarkdownBlockProps {
    /** What the text is, such as "Instructions". */
    label: string;
    value: string;
    /** While you still decide, it shows in full, so nothing slips through unseen. */
    isPending: boolean;
    /** The toggle's words once decided, such as "Show all instructions". */
    showLabel: string;
}

/** Markdown in an approval card: in full while pending, then cut to three lines with a toggle. */
export function ApprovalMarkdownBlock({
    label,
    value,
    isPending,
    showLabel,
}: IApprovalMarkdownBlockProps) {
    const [isExpanded, setIsExpanded] = useState(false);

    return (
        <div>
            <p className="text-xs font-medium text-muted-foreground">{label}</p>
            <TaskDescriptionView
                value={value}
                className={cn(
                    'mt-1 rounded-lg bg-muted/60 px-3 py-2',
                    !isPending && !isExpanded && 'line-clamp-3',
                )}
            />
            {isPending ? null : (
                <RoutineExpandButton
                    isExpanded={isExpanded}
                    onToggle={() => setIsExpanded(!isExpanded)}
                    showLabel={showLabel}
                />
            )}
        </div>
    );
}
