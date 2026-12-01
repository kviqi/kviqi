import { useState } from 'react';
import { TaskDescriptionView } from '@/components/containers/task-description-view';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

const LONG_DESCRIPTION_LENGTH = 180;

export interface IProposedSubtaskItemProps {
    title: string;
    description: string | null;
}

/**
 * One proposed subtask. Long descriptions start clamped and can be expanded.
 */
export function ProposedSubtaskItem({
    title,
    description,
}: IProposedSubtaskItemProps) {
    const [expanded, setExpanded] = useState(false);
    const trimmedDescription = description?.trim() ?? '';
    const isLong =
        trimmedDescription.length > LONG_DESCRIPTION_LENGTH ||
        trimmedDescription.split('\n').length > 3;

    return (
        <li className="space-y-1">
            <p className="text-sm font-medium text-foreground">{title}</p>
            {trimmedDescription !== '' ? (
                <div className="space-y-1">
                    <TaskDescriptionView
                        value={trimmedDescription}
                        className={cn(
                            'text-muted-foreground',
                            isLong && !expanded && 'max-h-20 overflow-hidden',
                        )}
                    />
                    {isLong ? (
                        <Button
                            type="button"
                            variant="link"
                            size="sm"
                            className="h-auto p-0 text-xs"
                            aria-expanded={expanded}
                            onClick={() => setExpanded((current) => !current)}
                        >
                            {expanded ? 'Show less' : 'Show more'}
                        </Button>
                    ) : null}
                </div>
            ) : null}
        </li>
    );
}
