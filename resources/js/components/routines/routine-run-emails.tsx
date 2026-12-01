import { Mail } from 'lucide-react';
import { useState } from 'react';
import { TaskDescriptionView } from '@/components/containers/task-description-view';
import { RoutineExpandButton } from '@/components/routines/routine-expand-button';
import { StatusPill } from '@/components/status-sets/status-pill';
import {
    ROUTINE_EMAIL_STATUS_COLORS,
    ROUTINE_EMAIL_STATUS_LABELS,
} from '@/lib/routines';

type TRoutineEmailData = App.Actions.Routine.Data.RoutineEmailData;

export interface IRoutineRunEmailsProps {
    /** The first of them; the server sends at most 10. */
    emails: TRoutineEmailData[];
    /** How many the run has in all. */
    total: number;
}

/**
 * The emails a run sent or asked to send: to whom, the subject and how it
 * went, then "+N more" for those not listed.
 */
export function RoutineRunEmails({ emails, total }: IRoutineRunEmailsProps) {
    if (emails.length === 0) {
        return null;
    }

    const moreCount = total - emails.length;

    return (
        <ul aria-label="Emails" className="grid gap-1.5">
            {emails.map((email) => (
                <RoutineRunEmail key={email.public_id} email={email} />
            ))}
            {moreCount > 0 ? (
                <li className="px-3 text-[13px] text-muted-foreground">
                    +{moreCount} more
                </li>
            ) : null}
        </ul>
    );
}

interface IRoutineRunEmailProps {
    email: TRoutineEmailData;
}

function RoutineRunEmail({ email }: IRoutineRunEmailProps) {
    const [showsBody, setShowsBody] = useState(false);
    const body = email.body?.trim() ?? '';

    return (
        <li className="rounded-lg bg-muted/50 px-3 py-2 text-[13.5px]">
            <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                <Mail
                    className="size-3.5 shrink-0 text-muted-foreground"
                    aria-hidden
                />
                <span className="min-w-0 truncate font-medium">
                    {email.subject}
                </span>
                <StatusPill
                    name={ROUTINE_EMAIL_STATUS_LABELS[email.status]}
                    color={ROUTINE_EMAIL_STATUS_COLORS[email.status]}
                />
            </div>
            <p className="mt-0.5 truncate text-[13px] text-muted-foreground">
                {email.source === 'delivery' ? 'Its answer, to ' : 'To '}
                {email.to.join(', ')}
            </p>
            {email.error ? (
                <p className="mt-0.5 text-[13px] text-destructive">
                    {email.error}
                </p>
            ) : null}
            {body !== '' ? (
                <>
                    {showsBody ? (
                        <TaskDescriptionView value={body} className="mt-2" />
                    ) : null}
                    <RoutineExpandButton
                        isExpanded={showsBody}
                        onToggle={() => setShowsBody(!showsBody)}
                        showLabel="Show the email"
                        hideLabel="Hide the email"
                    />
                </>
            ) : null}
        </li>
    );
}
