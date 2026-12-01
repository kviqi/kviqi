import { CircleHelp } from 'lucide-react';
import { Badge } from '@/components/ui/badge';

export interface IQuestionBadgeProps {
    className?: string;
}

/**
 * Marks a message the agent sent as a question it is waiting on.
 */
export function QuestionBadge({ className }: IQuestionBadgeProps) {
    return (
        <Badge variant="outline" className={className}>
            <CircleHelp aria-hidden />
            Question
        </Badge>
    );
}
