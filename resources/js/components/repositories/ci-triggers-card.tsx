import { useState } from 'react';
import { CiTriggerConfirmDialogs } from '@/components/repositories/ci-trigger-confirm-dialogs';
import { CiTriggerEventsList } from '@/components/repositories/ci-trigger-events-list';
import type { TCiTriggerEventData } from '@/components/repositories/ci-trigger-events-list';
import { CiTriggerFormDialog } from '@/components/repositories/ci-trigger-form-dialog';
import { CiTriggerRow } from '@/components/repositories/ci-trigger-row';
import type { TCiTriggerData } from '@/components/repositories/ci-trigger-row';
import type { TTriggerAgentOption } from '@/components/repositories/issue-trigger-form-dialog';
import type { TRepositoryData } from '@/components/repositories/repository-form-dialog';
import { WebhookSecretDialog } from '@/components/repositories/webhook-secret-dialog';
import type { TWebhookSecretData } from '@/components/repositories/webhook-secret-dialog';
import { SettingsCard } from '@/components/settings/settings-card';
import { Button } from '@/components/ui/button';

export interface ICiTriggersCardProps {
    repositories: TRepositoryData[];
    triggers: TCiTriggerData[];
    agents: TTriggerAgentOption[];
    events: TCiTriggerEventData[];
}

export function CiTriggersCard({
    repositories,
    triggers,
    agents,
    events,
}: ICiTriggersCardProps) {
    const [formTarget, setFormTarget] = useState<TCiTriggerData | 'new' | null>(
        null,
    );
    const [deletingTrigger, setDeletingTrigger] =
        useState<TCiTriggerData | null>(null);
    const [rotatingTrigger, setRotatingTrigger] =
        useState<TCiTriggerData | null>(null);
    const [activeSecret, setActiveSecret] = useState<TWebhookSecretData | null>(
        null,
    );

    const canCreate =
        repositories.some((repo) => repo.containers.length > 0) &&
        agents.length > 0;

    return (
        <>
            <SettingsCard
                title="GitHub CI failure triggers"
                description="Create a bug task with the failing job log and start an agent when CI fails on a branch (uses the same repository webhook with Workflow runs enabled)."
                action={
                    canCreate ? (
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => setFormTarget('new')}
                        >
                            Add CI trigger
                        </Button>
                    ) : null
                }
            >
                <div className="space-y-4 px-5 pb-5">
                    {triggers.length === 0 ? (
                        <div className="rounded-lg border border-dashed border-border p-6 text-center">
                            <p className="text-sm font-medium text-foreground">
                                No CI failure triggers yet
                            </p>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {canCreate
                                    ? 'Watch a branch (like main) so failing GitHub Actions workflows automatically open a bug task with the log and start an agent.'
                                    : 'Link a repository to a project and ensure an active agent is available before adding a trigger.'}
                            </p>
                            {canCreate ? (
                                <Button
                                    className="mt-4"
                                    size="sm"
                                    onClick={() => setFormTarget('new')}
                                >
                                    Add CI trigger
                                </Button>
                            ) : null}
                        </div>
                    ) : (
                        <ul className="divide-y divide-border rounded-md border border-border">
                            {triggers.map((trigger) => (
                                <CiTriggerRow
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
                                Recent CI failure activity
                            </h3>
                            <CiTriggerEventsList events={events} />
                        </div>
                    ) : null}
                </div>
            </SettingsCard>

            <CiTriggerFormDialog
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

            <CiTriggerConfirmDialogs
                deletingTrigger={deletingTrigger}
                rotatingTrigger={rotatingTrigger}
                onCloseDelete={() => setDeletingTrigger(null)}
                onCloseRotate={() => setRotatingTrigger(null)}
                onSecretRotated={setActiveSecret}
            />
        </>
    );
}
