import { CircleCheck, CircleX, Clock, TriangleAlert } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ComponentProps } from 'react';
import { Badge } from '@/components/ui/badge';

export type TDecidedStatus = Exclude<App.Enums.AgentApprovalStatus, 'pending'>;

export interface IStatusDisplay {
    label: string;
    icon: LucideIcon;
    variant: ComponentProps<typeof Badge>['variant'];
}

/** How each decided status shows: its label, icon and badge variant. */
export const STATUS_DISPLAY: Record<TDecidedStatus, IStatusDisplay> = {
    approved: { label: 'Approved', icon: CircleCheck, variant: 'default' },
    denied: { label: 'Denied', icon: CircleX, variant: 'secondary' },
    failed: { label: 'Failed', icon: TriangleAlert, variant: 'destructive' },
    expired: { label: 'Expired', icon: Clock, variant: 'outline' },
};

export interface IApprovalStatusProps {
    status: TDecidedStatus;
    resultMessage: string | null;
}

/**
 * The outcome of a decided approval, with the result or reason when there is one.
 */
export function ApprovalStatus({
    status,
    resultMessage,
}: IApprovalStatusProps) {
    const display = STATUS_DISPLAY[status];
    const Icon = display.icon;
    const showMessage =
        resultMessage !== null &&
        (status === 'approved' || status === 'failed');

    return (
        <div className="flex flex-wrap items-center gap-2">
            <Badge variant={display.variant}>
                <Icon aria-hidden />
                {display.label}
            </Badge>
            {showMessage ? (
                <p className="min-w-0 text-xs text-muted-foreground">
                    {resultMessage}
                </p>
            ) : null}
        </div>
    );
}
