import type { Page } from '@inertiajs/core';
import { Form } from '@inertiajs/react';
import { useState } from 'react';
import type { TCiTriggerData } from '@/components/repositories/ci-trigger-row';
import { CiTriggerRuleFields } from '@/components/repositories/ci-trigger-rule-fields';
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
    store as storeCiTrigger,
    update as updateCiTrigger,
} from '@/routes/github-ci-triggers';

export interface ICiTriggerFormDialogProps {
    trigger: TCiTriggerData | null;
    open: boolean;
    repositories: TRepositoryData[];
    agents: TTriggerAgentOption[];
    onOpenChange(open: boolean): void;
    onSecretCreated(secret: TWebhookSecretData): void;
}

export function CiTriggerFormDialog({
    trigger,
    open,
    repositories,
    agents,
    onOpenChange,
    onSecretCreated,
}: ICiTriggerFormDialogProps) {
    const linkedRepos = repositories.filter((r) => r.containers.length > 0);
    const [repoId, setRepoId] = useState(
        trigger?.repository_public_id ?? linkedRepos[0]?.public_id ?? '',
    );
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

    const handleSuccess = (page: Page): void => {
        onOpenChange(false);
        const flashed = (
            page.flash as { github_webhook_secret?: TWebhookSecretData }
        ).github_webhook_secret;

        if (flashed) {
            onSecretCreated(flashed);
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {trigger
                            ? 'Edit CI failure trigger'
                            : 'Add CI failure trigger'}
                    </DialogTitle>
                    <DialogDescription>
                        When CI fails on this branch, kviqi fetches the failing
                        job log, creates a bug task, and starts the agent once
                        per commit.
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...(trigger
                        ? updateCiTrigger.form(trigger.public_id)
                        : storeCiTrigger.form())}
                    transform={(data) => ({
                        ...data,
                        repository_public_id: repoId,
                        container_public_id: containerId,
                        agent_public_id: agentId,
                        workflow_name:
                            typeof data.workflow_name === 'string' &&
                            data.workflow_name.trim() !== ''
                                ? data.workflow_name.trim()
                                : null,
                        enabled,
                    })}
                    options={{ preserveScroll: true }}
                    disableWhileProcessing
                    onSuccess={handleSuccess}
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
                            <CiTriggerRuleFields
                                key={trigger ? trigger.public_id : repoId}
                                defaultBranch={
                                    trigger?.branch ??
                                    selectedRepo?.default_branch ??
                                    'main'
                                }
                                defaultWorkflowName={
                                    trigger?.workflow_name ?? ''
                                }
                                defaultMaxRunsPerHour={
                                    trigger?.max_runs_per_hour ?? 5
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
