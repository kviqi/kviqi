import { TriangleAlert } from 'lucide-react';
import { Alert, AlertDescription } from '@/components/ui/alert';

export interface IRoutineEmailsAnyoneWarningProps {
    /** What to do about it, after the warning itself. */
    advice?: string;
}

/** Warns that a routine may email anyone without asking, since no recipients are allowed explicitly. */
export function RoutineEmailsAnyoneWarning({
    advice,
}: IRoutineEmailsAnyoneWarningProps) {
    return (
        <Alert className="border-warning/40 bg-warning/10">
            <TriangleAlert aria-hidden />
            <AlertDescription>
                It can email anyone, without asking you first. That includes
                someone a misleading comment or document points it to.
                {advice ? ` ${advice}` : ''}
            </AlertDescription>
        </Alert>
    );
}
