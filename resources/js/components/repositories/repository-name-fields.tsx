import { useState } from 'react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { TGitHubRepositoryData } from '@/hooks/use-github-repository-suggestions';

export interface IRepositoryNameFieldsProps {
    repository: App.Actions.Repository.Data.RepositoryData | null;
    /** Offered in a dropdown when adding a repository, not when editing. */
    suggestions: TGitHubRepositoryData[];
    hint: string | null;
    errors: Record<string, string | undefined>;
}

const HINT_ID = 'repository-name-hint';

/**
 * The repository name and its default branch. When adding one, the
 * repositories the GitHub token can see are offered in a dropdown, and
 * picking one fills in its name and default branch. The name can still be
 * typed.
 */
export function RepositoryNameFields({
    repository,
    suggestions: offered,
    hint: offeredHint,
    errors,
}: IRepositoryNameFieldsProps) {
    const suggestions = repository ? [] : offered;
    const hint = repository ? null : offeredHint;
    const [name, setName] = useState(repository?.name ?? '');
    const [defaultBranch, setDefaultBranch] = useState(
        repository?.default_branch ?? 'main',
    );
    const hasSuggestions = suggestions.length > 0;
    const findSuggestion = (
        candidate: string,
    ): TGitHubRepositoryData | undefined =>
        suggestions.find(
            (suggestion) =>
                suggestion.name.toLowerCase() ===
                candidate.trim().toLowerCase(),
        );
    const picked = findSuggestion(name);

    /** Sets the name, and the default branch of a matching suggestion. */
    const changeName = (newName: string): void => {
        setName(newName);

        const match = findSuggestion(newName);

        if (match) {
            setDefaultBranch(match.default_branch);
        }
    };

    return (
        <>
            {hasSuggestions ? (
                <div className="grid gap-2">
                    <Label htmlFor="repository-github-pick">
                        Your GitHub repositories
                    </Label>
                    <Select
                        value={picked?.name ?? ''}
                        onValueChange={changeName}
                    >
                        <SelectTrigger
                            id="repository-github-pick"
                            className="w-full"
                        >
                            <SelectValue placeholder="Pick a repository" />
                        </SelectTrigger>
                        <SelectContent>
                            {suggestions.map((suggestion) => (
                                <SelectItem
                                    key={suggestion.name}
                                    value={suggestion.name}
                                >
                                    {suggestion.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
            ) : null}

            <div className="grid gap-2">
                <Label htmlFor="repository-name">Repository</Label>
                <Input
                    id="repository-name"
                    name="name"
                    value={name}
                    onChange={(event) => changeName(event.target.value)}
                    placeholder="owner/repo"
                    autoComplete="off"
                    aria-describedby={hint ? HINT_ID : undefined}
                    required
                    autoFocus={!hasSuggestions}
                />
                {hint ? (
                    <p id={HINT_ID} className="text-sm text-muted-foreground">
                        {hint}
                    </p>
                ) : null}
                <InputError message={errors.name} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="repository-default-branch">
                    Default branch
                </Label>
                <Input
                    id="repository-default-branch"
                    name="default_branch"
                    value={defaultBranch}
                    onChange={(event) => setDefaultBranch(event.target.value)}
                    autoComplete="off"
                />
                <InputError message={errors.default_branch} />
            </div>
        </>
    );
}
