import InputError from '@/components/input-error';
import type { TRepositoryData } from '@/components/repositories/repository-form-dialog';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

export type TTriggerAgentOption =
    App.Actions.GitHubIssueTrigger.Data.GitHubIssueTriggerAgentOptionData;

export interface IIssueTriggerTargetFieldsProps {
    isEditing: boolean;
    repositories: TRepositoryData[];
    agents: TTriggerAgentOption[];
    selection: {
        repoId: string;
        containerId: string;
        agentId: string;
    };
    errors: Record<string, string | undefined>;
    onRepoChange(repoId: string): void;
    onContainerChange(containerId: string): void;
    onAgentChange(agentId: string): void;
}

export function IssueTriggerTargetFields({
    isEditing,
    repositories,
    agents,
    selection,
    errors,
    onRepoChange,
    onContainerChange,
    onAgentChange,
}: IIssueTriggerTargetFieldsProps) {
    const linkedRepos = repositories.filter((r) => r.containers.length > 0);
    const selectedRepo =
        repositories.find((r) => r.public_id === selection.repoId) ?? null;

    return (
        <>
            {!isEditing ? (
                <div className="grid gap-2">
                    <Label htmlFor="trigger-repository">Repository</Label>
                    <Select
                        value={selection.repoId}
                        onValueChange={onRepoChange}
                    >
                        <SelectTrigger id="trigger-repository">
                            <SelectValue placeholder="Pick a linked repository" />
                        </SelectTrigger>
                        <SelectContent>
                            {linkedRepos.map((repo) => (
                                <SelectItem
                                    key={repo.public_id}
                                    value={repo.public_id}
                                >
                                    {repo.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={errors.repository_public_id} />
                </div>
            ) : null}

            <div className="grid gap-2">
                <Label htmlFor="trigger-container">Project or sprint</Label>
                <Select
                    value={selection.containerId}
                    onValueChange={onContainerChange}
                >
                    <SelectTrigger id="trigger-container">
                        <SelectValue placeholder="Pick a linked project" />
                    </SelectTrigger>
                    <SelectContent>
                        {(selectedRepo?.containers ?? []).map((container) => (
                            <SelectItem
                                key={container.public_id}
                                value={container.public_id}
                            >
                                {container.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <InputError message={errors.container_public_id} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="trigger-agent">Agent</Label>
                <Select value={selection.agentId} onValueChange={onAgentChange}>
                    <SelectTrigger id="trigger-agent">
                        <SelectValue placeholder="Pick an agent" />
                    </SelectTrigger>
                    <SelectContent>
                        {agents.map((agent) => (
                            <SelectItem
                                key={agent.public_id}
                                value={agent.public_id}
                            >
                                {agent.avatar_emoji
                                    ? `${agent.avatar_emoji} `
                                    : ''}
                                {agent.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <InputError message={errors.agent_public_id} />
            </div>
        </>
    );
}
