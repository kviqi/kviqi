import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { AgentRunStatusPill } from '@/components/agents/agent-run-status-pill';
import { TaskDescriptionView } from '@/components/containers/task-description-view';
import { RoutineExpandButton } from '@/components/routines/routine-expand-button';
import { RoutineRunEmails } from '@/components/routines/routine-run-emails';
import { StatusPill } from '@/components/status-sets/status-pill';
import { formatCost } from '@/lib/format-cost';
import { formatRoutineTime, runAnswerHref } from '@/lib/routines';
import { cn } from '@/lib/utils';

type TRoutineData = App.Actions.Routine.Data.RoutineData;
type TRoutineRunData = App.Actions.Routine.Data.RoutineRunData;

export interface IRoutineHistoryRowProps {
    entry: TRoutineRunData;
    routine: TRoutineData;
    now: Date | null;
}

/**
 * One entry in a routine's history: a run with its state, cost and answer, a
 * link to where it answered and the emails it sent, or a time it was skipped because its
 * agent's machine was off or its previous run was still going.
 */
export function RoutineHistoryRow({
    entry,
    routine,
    now,
}: IRoutineHistoryRowProps) {
    const [showsAnswer, setShowsAnswer] = useState(false);
    const isMissed = entry.kind === 'missed';
    const answer = entry.answer?.trim() ?? '';
    const answerHref = runAnswerHref(
        entry.conversation_public_id,
        entry.task_public_id,
    );

    return (
        <li className="grid gap-1.5 rounded-[7px] px-2.5 py-2.5 text-[14.5px] hover:bg-muted/40">
            <div className="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                {isMissed ? (
                    <StatusPill name="Missed" color="var(--warning)" />
                ) : entry.status ? (
                    <AgentRunStatusPill status={entry.status} />
                ) : null}
                <time
                    dateTime={entry.at}
                    suppressHydrationWarning
                    className="font-medium"
                >
                    {isMissed ? 'Due ' : ''}
                    {formatRoutineTime(entry.at, now)}
                </time>
                {entry.cost_usd !== null ? (
                    <span className="text-[13px] text-muted-foreground">
                        {formatCost(entry.cost_usd)}
                    </span>
                ) : null}
                {answerHref ? (
                    <Link
                        href={answerHref}
                        className="ml-auto rounded-sm text-[13px] font-medium text-primary hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        {entry.task_public_id ? 'Open task' : 'Open answer'}
                    </Link>
                ) : null}
            </div>
            {isMissed ? (
                <p className="text-[13px] text-muted-foreground">
                    {entry.miss_reason === 'run_still_going'
                        ? 'Skipped: its previous run was still going.'
                        : `Skipped: ${routine.agent.name}’s machine was off.`}
                </p>
            ) : null}
            {entry.status === 'failed' ? (
                <p className="text-[13px] text-destructive">
                    {entry.error_code
                        ? `It failed: ${entry.error_code}.`
                        : 'It failed.'}
                </p>
            ) : null}
            {answer !== '' ? (
                <div>
                    <TaskDescriptionView
                        value={answer}
                        className={cn(!showsAnswer && 'line-clamp-3')}
                    />
                    <RoutineExpandButton
                        isExpanded={showsAnswer}
                        onToggle={() => setShowsAnswer(!showsAnswer)}
                        showLabel="Show the whole answer"
                    />
                </div>
            ) : null}
            {isMissed ? null : (
                <RoutineRunEmails
                    emails={entry.emails}
                    total={entry.email_count}
                />
            )}
        </li>
    );
}
