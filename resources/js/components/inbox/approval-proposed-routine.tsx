import { CalendarClock } from 'lucide-react';
import { ApprovalMarkdownBlock } from '@/components/inbox/approval-markdown-block';
import { RoutineDetailRow } from '@/components/routines/routine-detail-row';
import { RoutineEmailsAnyoneWarning } from '@/components/routines/routine-emails-anyone-warning';
import { RoutinePermissionPill } from '@/components/routines/routine-permission-pill';
import { allowedRoutineActions } from '@/lib/routines';

type TProposedRoutineData = App.Actions.AgentApproval.Data.ProposedRoutineData;

export interface IApprovalProposedRoutineProps {
    routine: TProposedRoutineData;
    /** While you still decide, the instructions show in full, so nothing slips through unseen. */
    isPending: boolean;
}

/**
 * A routine an agent proposes, all of it: name, agent, schedule, scope,
 * instructions, skills, what it may do (Do it marked), where its answer goes
 * and who it may email.
 */
export function ApprovalProposedRoutine({
    routine,
    isPending,
}: IApprovalProposedRoutineProps) {
    const allowedActions = allowedRoutineActions(routine.permissions);

    return (
        <div className="space-y-2.5">
            <div>
                <p className="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                    <CalendarClock className="size-3.5 shrink-0" aria-hidden />
                    New routine
                </p>
                <p className="text-[15px] font-semibold">{routine.name}</p>
                <p className="text-[13px] text-muted-foreground">
                    {routine.agent_name} · {routine.schedule_description} (
                    {routine.timezone})
                </p>
            </div>
            <dl className="grid gap-1.5 text-[13.5px]">
                <RoutineDetailRow size="compact" label="Scope">
                    {routine.scope_name ?? 'None: workspace-wide projects'}
                </RoutineDetailRow>
                <RoutineDetailRow size="compact" label="May do">
                    {allowedActions.length === 0 ? (
                        'Only reads'
                    ) : (
                        <span className="flex flex-wrap gap-1.5">
                            {allowedActions.map(({ action, label }) => (
                                <RoutinePermissionPill
                                    key={action}
                                    label={label}
                                    permission={routine.permissions[action]}
                                />
                            ))}
                        </span>
                    )}
                </RoutineDetailRow>
                <RoutineDetailRow size="compact" label="Delivers to">
                    {routine.delivery_description}
                </RoutineDetailRow>
                {routine.permissions.email === 'off' ? null : (
                    <RoutineDetailRow size="compact" label="May email">
                        {routine.allowed_recipients?.join(', ') || 'Anyone'}
                    </RoutineDetailRow>
                )}
                {routine.skill_names.length > 0 ? (
                    <RoutineDetailRow size="compact" label="Skills">
                        <span className="font-mono text-[13px]">
                            {routine.skill_names.join(', ')}
                        </span>
                    </RoutineDetailRow>
                ) : null}
            </dl>
            {routine.emails_anyone ? <RoutineEmailsAnyoneWarning /> : null}
            <ApprovalMarkdownBlock
                label="Instructions"
                value={routine.instructions}
                isPending={isPending}
                showLabel="Show all instructions"
            />
        </div>
    );
}
