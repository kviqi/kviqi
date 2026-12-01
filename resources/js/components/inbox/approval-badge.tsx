import { ShieldCheck } from 'lucide-react';
import { Badge } from '@/components/ui/badge';

export interface IApprovalBadgeProps {
    className?: string;
}

/**
 * Marks a message that asks you to approve an agent's proposed change.
 */
export function ApprovalBadge({ className }: IApprovalBadgeProps) {
    return (
        <Badge variant="outline" className={className}>
            <ShieldCheck aria-hidden />
            Approval
        </Badge>
    );
}
