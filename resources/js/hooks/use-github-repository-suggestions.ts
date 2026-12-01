import { router } from '@inertiajs/react';
import { useState } from 'react';

export type TGitHubRepositoryData =
    App.Actions.GitHub.Data.GitHubRepositoryData;

export interface IUseGitHubRepositorySuggestionsOptions {
    /** The `github_repositories` prop; undefined until it has been loaded. */
    githubRepositories: TGitHubRepositoryData[] | undefined;
    hasToken: boolean;
    /** Names already added to the stack, left out of the suggestions. */
    addedNames: string[];
}

export interface IUseGitHubRepositorySuggestionsReturn {
    suggestions: TGitHubRepositoryData[];
    hint: string | null;
    load(): void;
}

/**
 * The repositories the stack's GitHub read token can see, offered when adding
 * one. `load` fetches them with a partial reload; nothing is fetched without
 * a token.
 */
export function useGitHubRepositorySuggestions({
    githubRepositories,
    hasToken,
    addedNames,
}: IUseGitHubRepositorySuggestionsOptions): IUseGitHubRepositorySuggestionsReturn {
    const [isLoading, setIsLoading] = useState(false);

    /** Reloads the list each time; the server caches it for a while. */
    const load = (): void => {
        if (!hasToken || isLoading) {
            return;
        }

        router.reload({
            only: ['github_repositories'],
            showProgress: false,
            onStart: () => setIsLoading(true),
            onFinish: () => setIsLoading(false),
        });
    };

    const added = new Set(addedNames.map((name) => name.toLowerCase()));
    const suggestions = (githubRepositories ?? []).filter(
        (repository) => !added.has(repository.name.toLowerCase()),
    );

    const hint =
        isLoading && githubRepositories === undefined
            ? 'Loading your repositories…'
            : githubRepositories?.length === 0
              ? "The GitHub token can't see any repositories, or GitHub couldn't be reached."
              : null;

    return { suggestions, hint, load };
}
