import type { Page } from '@inertiajs/core';
import { Form } from '@inertiajs/react';
import { useState } from 'react';
import type { TIssueTriggerData } from '@/components/repositories/issue-trigger-row';
import { IssueTriggerRuleFields } from '@/components/repositories/issue-trigger-rule-fields';
import { IssueTriggerTargetFields } from '@/components/repositories/issue-trigger-target-fields';
import type { TTriggerAgentOption } from '@/components/repositories/issue-trigger-target-fields';
import type { TRepositoryData } from '@/components/repositories/repository-form-dialog';
import type { TWebhookSecretData } from '@/components/repositories/webhook-secret-dialog';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import {
    store as storeTrigger,
    update as updateTrigger,
} from '@/routes/github-issue-triggers';

export type { TTriggerAgentOption };

export interface IIssueTriggerFormDialogProps {
    trigger: TIssueTriggerData | null;
    open: boolean;
    repositories: TRepositoryData[];
    agents: TTriggerAgentOption[];
    onOpenChange(open: boolean): void;
    onSecretCreated(secret: TWebhookSecretData): void;
}

export function IssueTriggerFormDialog({
    trigger,
    open,
    repositories,
    agents,
    onOpenChange,
    onSecretCreated,
}: IIssueTriggerFormDialogProps) {
    const linkedRepos = repositories.filter((r) => r.containers.length > 0);
    const defaultRepoId =
        trigger?.repository_public_id ?? linkedRepos[0]?.public_id ?? '';
    const [repoId, setRepoId] = useState(defaultRepoId);
    const selectedRepo =
        repositories.find((r) => r.public_id === repoId) ?? null;
    const [containerId, setContainerId] = useState(
        trigger?.container_public_id ??
            selectedRepo?.containers[0]?.public_id ??
            '',
    );
    const [agentId, setAgentId] = useState(
        trigger?.agent_public_id ?? agents[0]?.public_id ?? '',
    );
    const [enabled, setEnabled] = useState(trigger?.enabled ?? true);

    const handleRepoChange = (nextRepoId: string): void => {
        setRepoId(nextRepoId);
        const nextRepo = repositories.find((r) => r.public_id === nextRepoId);
        setContainerId(nextRepo?.containers[0]?.public_id ?? '');
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {trigger ? 'Edit issue trigger' : 'Add issue trigger'}
                    </DialogTitle>
                    <DialogDescription>
                        When a GitHub issue gets this label, kviqi creates a
                        task, assigns the agent, and starts its run once per
                        issue.
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...(trigger
                        ? updateTrigger.form(trigger.public_id)
                        : storeTrigger.form())}
                    transform={(data) => ({
                        ...data,
                        repository_public_id: repoId,
                        container_public_id: containerId,
                        agent_public_id: agentId,
                        enabled,
                    })}
                    options={{ preserveScroll: true }}
                    disableWhileProcessing
                    onSuccess={(page: Page) => {
                        onOpenChange(false);
                        const flashed = (
                            page.flash as {
                                github_webhook_secret?: TWebhookSecretData;
                            }
                        ).github_webhook_secret;

                        if (flashed) {
                            onSecretCreated(flashed);
                        }
                    }}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <IssueTriggerTargetFields
                                isEditing={trigger !== null}
                                repositories={repositories}
                                agents={agents}
                                selection={{ repoId, containerId, agentId }}
                                errors={errors}
                                onRepoChange={handleRepoChange}
                                onContainerChange={setContainerId}
                                onAgentChange={setAgentId}
                            />

                            <IssueTriggerRuleFields
                                defaultLabel={trigger?.label ?? 'kviqi'}
                                defaultMaxRunsPerHour={
                                    trigger?.max_runs_per_hour ?? 10
                                }
                                enabled={enabled}
                                errors={errors}
                                onEnabledChange={setEnabled}
                            />

                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => onOpenChange(false)}
                                    disabled={processing}
                                >
                                    Cancel
                                </Button>
                                <Button
                                    type="submit"
                                    disabled={
                                        processing ||
                                        !repoId ||
                                        !containerId ||
                                        !agentId
                                    }
                                >
                                    {processing ? <Spinner /> : null}
                                    {trigger ? 'Save' : 'Add trigger'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
