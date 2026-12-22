import { useState } from 'react';
import { IssueTriggerConfirmDialogs } from '@/components/repositories/issue-trigger-confirm-dialogs';
import { IssueTriggerEventsList } from '@/components/repositories/issue-trigger-events-list';
import type { TIssueTriggerEventData } from '@/components/repositories/issue-trigger-events-list';
import { IssueTriggerFormDialog } from '@/components/repositories/issue-trigger-form-dialog';
import type { TTriggerAgentOption } from '@/components/repositories/issue-trigger-form-dialog';
import { IssueTriggerRow } from '@/components/repositories/issue-trigger-row';
import type { TIssueTriggerData } from '@/components/repositories/issue-trigger-row';
import type { TRepositoryData } from '@/components/repositories/repository-form-dialog';
import { WebhookSecretDialog } from '@/components/repositories/webhook-secret-dialog';
import type { TWebhookSecretData } from '@/components/repositories/webhook-secret-dialog';
import { SettingsCard } from '@/components/settings/settings-card';
import { Button } from '@/components/ui/button';

export interface IIssueTriggersCardProps {
    repositories: TRepositoryData[];
    triggers: TIssueTriggerData[];
    agents: TTriggerAgentOption[];
    events: TIssueTriggerEventData[];
}

export function IssueTriggersCard({
    repositories,
    triggers,
    agents,
    events,
}: IIssueTriggersCardProps) {
    const [formTarget, setFormTarget] = useState<
        TIssueTriggerData | 'new' | null
    >(null);
    const [deletingTrigger, setDeletingTrigger] =
        useState<TIssueTriggerData | null>(null);
    const [rotatingTrigger, setRotatingTrigger] =
        useState<TIssueTriggerData | null>(null);
    const [activeSecret, setActiveSecret] = useState<TWebhookSecretData | null>(
        null,
    );

    const canCreate =
        repositories.some((repo) => repo.containers.length > 0) &&
        agents.length > 0;

    return (
        <>
            <SettingsCard
                title="GitHub issue triggers"
                description="Start an agent automatically when a GitHub issue gets a label. Each issue starts at most one run."
                action={
                    canCreate ? (
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => setFormTarget('new')}
                        >
                            Add trigger
                        </Button>
                    ) : null
                }
            >
                <div className="space-y-4 px-5 pb-5">
                    {triggers.length === 0 ? (
                        <div className="rounded-lg border border-dashed border-border p-6 text-center">
                            <p className="text-sm font-medium text-foreground">
                                No issue triggers yet
                            </p>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {canCreate
                                    ? 'Map a GitHub label (like "kviqi") to an agent so labeling an issue creates a task and starts a run.'
                                    : 'Link a repository to a project and ensure an active agent is available before adding a trigger.'}
                            </p>
                            {canCreate ? (
                                <Button
                                    className="mt-4"
                                    size="sm"
                                    onClick={() => setFormTarget('new')}
                                >
                                    Add trigger
                                </Button>
                            ) : null}
                        </div>
                    ) : (
                        <ul className="divide-y divide-border rounded-md border border-border">
                            {triggers.map((trigger) => (
                                <IssueTriggerRow
                                    key={trigger.public_id}
                                    trigger={trigger}
                                    onEdit={setFormTarget}
                                    onDelete={setDeletingTrigger}
                                    onRotateSecret={setRotatingTrigger}
                                />
                            ))}
                        </ul>
                    )}

                    {triggers.length > 0 || events.length > 0 ? (
                        <div className="space-y-2">
                            <h3 className="text-xs font-medium text-muted-foreground">
                                Recent webhook activity
                            </h3>
                            <IssueTriggerEventsList events={events} />
                        </div>
                    ) : null}
                </div>
            </SettingsCard>

            <IssueTriggerFormDialog
                key={
                    formTarget === 'new'
                        ? 'new'
                        : (formTarget?.public_id ?? 'closed')
                }
                trigger={formTarget === 'new' ? null : formTarget}
                open={formTarget !== null}
                repositories={repositories}
                agents={agents}
                onOpenChange={(open) => {
                    if (!open) {
                        setFormTarget(null);
                    }
                }}
                onSecretCreated={setActiveSecret}
            />

            <WebhookSecretDialog
                secret={activeSecret}
                onOpenChange={(open) => {
                    if (!open) {
                        setActiveSecret(null);
                    }
                }}
            />

            <IssueTriggerConfirmDialogs
                deletingTrigger={deletingTrigger}
                rotatingTrigger={rotatingTrigger}
                onCloseDelete={() => setDeletingTrigger(null)}
                onCloseRotate={() => setRotatingTrigger(null)}
                onSecretRotated={setActiveSecret}
            />
        </>
    );
}
