import { Head } from '@inertiajs/react';
import { useState } from 'react';
import type { TCiTriggerEventData } from '@/components/repositories/ci-trigger-events-list';
import type { TCiTriggerData } from '@/components/repositories/ci-trigger-row';
import { CiTriggersCard } from '@/components/repositories/ci-triggers-card';
import { DeleteRepositoryDialog } from '@/components/repositories/delete-repository-dialog';
import type { TIssueTriggerEventData } from '@/components/repositories/issue-trigger-events-list';
import type { TTriggerAgentOption } from '@/components/repositories/issue-trigger-form-dialog';
import type { TIssueTriggerData } from '@/components/repositories/issue-trigger-row';
import { IssueTriggersCard } from '@/components/repositories/issue-triggers-card';
import { RepositoryFormDialog } from '@/components/repositories/repository-form-dialog';
import type { TRepositoryData } from '@/components/repositories/repository-form-dialog';
import { RepositoryList } from '@/components/repositories/repository-list';
import { SettingsCard } from '@/components/settings/settings-card';
import { SettingsPageHeader } from '@/components/settings/settings-page-header';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { useGitHubRepositorySuggestions } from '@/hooks/use-github-repository-suggestions';
import type { TGitHubRepositoryData } from '@/hooks/use-github-repository-suggestions';
import { edit as editAiSettings } from '@/routes/ai-settings';
import { edit as editGitHubSettings } from '@/routes/github-settings';
import { index as repositoriesIndex } from '@/routes/repositories';

export interface IRepositoriesPageProps {
    repositories: TRepositoryData[];
    issue_triggers: TIssueTriggerData[];
    trigger_agents: TTriggerAgentOption[];
    trigger_events: TIssueTriggerEventData[];
    ci_triggers: TCiTriggerData[];
    ci_trigger_events: TCiTriggerEventData[];
    github: App.Actions.GitHub.Data.GitHubSettingsData;
    /** Loaded by a partial reload when the Add dialog opens. */
    github_repositories?: TGitHubRepositoryData[];
}

export default function Repositories({
    repositories,
    issue_triggers,
    trigger_agents,
    trigger_events,
    ci_triggers,
    ci_trigger_events,
    github,
    github_repositories,
}: IRepositoriesPageProps) {
    const [formTarget, setFormTarget] = useState<
        TRepositoryData | 'new' | null
    >(null);
    const [deletingRepository, setDeletingRepository] =
        useState<TRepositoryData | null>(null);
    const githubRepositorySuggestions = useGitHubRepositorySuggestions({
        githubRepositories: github_repositories,
        hasToken: github.has_token,
        addedNames: repositories.map((repository) => repository.name),
    });

    const openAddForm = (): void => {
        setFormTarget('new');
        githubRepositorySuggestions.load();
    };

    const tokenHint = github.has_token ? undefined : (
        <>
            Pull requests and CI logs show limited detail until a read token is
            saved on the{' '}
            <TextLink href={editGitHubSettings()}>GitHub page</TextLink>.
        </>
    );

    return (
        <>
            <Head title="Repositories" />

            <SettingsPageHeader
                title="Repositories"
                description="GitHub repositories agents may work on. Link one to a project or a sprint series in its settings."
                action={
                    repositories.length > 0 ? (
                        <Button
                            className="min-h-11 sm:min-h-9"
                            onClick={openAddForm}
                        >
                            Add repository
                        </Button>
                    ) : null
                }
            />

            <SettingsCard title="Your repositories" description={tokenHint}>
                <div className="px-5 pb-5">
                    <RepositoryList
                        repositories={repositories}
                        onAdd={openAddForm}
                        onEdit={setFormTarget}
                        onDelete={setDeletingRepository}
                    />
                </div>
            </SettingsCard>

            <IssueTriggersCard
                repositories={repositories}
                triggers={issue_triggers}
                agents={trigger_agents}
                events={trigger_events}
            />

            <CiTriggersCard
                repositories={repositories}
                triggers={ci_triggers}
                agents={trigger_agents}
                events={ci_trigger_events}
            />

            <RepositoryFormDialog
                repository={formTarget === 'new' ? null : formTarget}
                open={formTarget !== null}
                suggestions={githubRepositorySuggestions.suggestions}
                suggestionsHint={githubRepositorySuggestions.hint}
                onOpenChange={(open) => !open && setFormTarget(null)}
            />

            <DeleteRepositoryDialog
                repository={deletingRepository}
                onOpenChange={(open) => !open && setDeletingRepository(null)}
            />
        </>
    );
}

Repositories.layout = {
    breadcrumbs: [
        { title: 'Stack settings', href: editAiSettings() },
        { title: 'Repositories', href: repositoriesIndex() },
    ],
};
