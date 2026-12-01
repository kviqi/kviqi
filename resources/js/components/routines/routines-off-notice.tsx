import { Link } from '@inertiajs/react';
import { PauseCircle } from 'lucide-react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { edit as editRoutineSettings } from '@/routes/routine-settings';

export interface IRoutinesOffNoticeProps {
    /** Whether you can turn them back on. */
    canChange: boolean;
}

/** Says routines are off for the workspace, so none of them run. */
export function RoutinesOffNotice({ canChange }: IRoutinesOffNoticeProps) {
    return (
        <Alert>
            <PauseCircle aria-hidden />
            <AlertTitle>Routines are off for this workspace</AlertTitle>
            <AlertDescription>
                <p>
                    None of them run until they are turned on again.{' '}
                    {canChange ? (
                        <Link
                            href={editRoutineSettings()}
                            className="font-medium text-foreground underline underline-offset-4"
                        >
                            Turn them on in stack settings
                        </Link>
                    ) : (
                        'A stack admin can turn them on in stack settings.'
                    )}
                </p>
            </AlertDescription>
        </Alert>
    );
}
