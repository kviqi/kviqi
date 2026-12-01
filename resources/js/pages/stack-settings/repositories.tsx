import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { DeleteRepositoryDialog } from '@/components/repositories/delete-repository-dialog';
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
    github: App.Actions.GitHub.Data.GitHubSettingsData;
    /** Loaded by a partial reload when the Add dialog opens. */
    github_repositories?: TGitHubRepositoryData[];
}

export default function Repositories({
    repositories,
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

            <SettingsCard
                title="Your repositories"
                description={
                    github.has_token ? undefined : (
                        <>
                            Pull requests show without their status until a read
                            token is saved on the{' '}
                            <TextLink href={editGitHubSettings()}>
                                GitHub page
                            </TextLink>
                            .
                        </>
                    )
                }
            >
                <div className="px-5 pb-5">
                    <RepositoryList
                        repositories={repositories}
                        onAdd={openAddForm}
                        onEdit={setFormTarget}
                        onDelete={setDeletingRepository}
                    />
                </div>
            </SettingsCard>

            <RepositoryFormDialog
                repository={formTarget === 'new' ? null : formTarget}
                open={formTarget !== null}
                suggestions={githubRepositorySuggestions.suggestions}
                suggestionsHint={githubRepositorySuggestions.hint}
                onOpenChange={(open) => {
                    if (!open) {
                        setFormTarget(null);
                    }
                }}
            />

            <DeleteRepositoryDialog
                repository={deletingRepository}
                onOpenChange={(open) => {
                    if (!open) {
                        setDeletingRepository(null);
                    }
                }}
            />
        </>
    );
}

Repositories.layout = {
    breadcrumbs: [
        {
            title: 'Stack settings',
            href: editAiSettings(),
        },
        {
            title: 'Repositories',
            href: repositoriesIndex(),
        },
    ],
};
