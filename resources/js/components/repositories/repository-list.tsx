import { Link } from '@inertiajs/react';
import type { TRepositoryData } from '@/components/repositories/repository-form-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { show as showContainer } from '@/routes/containers';

export interface IRepositoryListProps {
    repositories: TRepositoryData[];
    onAdd(): void;
    onEdit(repository: TRepositoryData): void;
    onDelete(repository: TRepositoryData): void;
}

export function RepositoryList({
    repositories,
    onAdd,
    onEdit,
    onDelete,
}: IRepositoryListProps) {
    if (repositories.length === 0) {
        return (
            <div className="rounded-lg border border-dashed border-border p-8 text-center">
                <p className="text-sm font-medium text-foreground">
                    No repositories yet
                </p>
                <p className="mt-2 text-sm text-muted-foreground">
                    Add a GitHub repository, then link it to a project or a
                    sprint series in that container's settings.
                </p>
                <Button className="mt-4" size="sm" onClick={onAdd}>
                    Add repository
                </Button>
            </div>
        );
    }

    return (
        <ul className="divide-y divide-border rounded-md border border-border">
            {repositories.map((repository) => (
                <li
                    key={repository.public_id}
                    className="flex flex-col gap-3 p-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div className="min-w-0 space-y-1">
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="truncate text-sm font-medium">
                                {repository.name}
                            </span>
                            <Badge variant="secondary">
                                {repository.default_branch}
                            </Badge>
                        </div>
                        <p className="text-xs text-muted-foreground">
                            {repository.containers.length === 0
                                ? 'Not linked to a container'
                                : 'Linked to '}
                            {repository.containers.map((container, index) => (
                                <span key={container.public_id}>
                                    {index > 0 ? ', ' : null}
                                    <Link
                                        href={showContainer(
                                            container.public_id,
                                        )}
                                        className="underline-offset-4 hover:underline"
                                    >
                                        {container.name}
                                    </Link>
                                </span>
                            ))}
                        </p>
                    </div>
                    <div className="flex shrink-0 gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => onEdit(repository)}
                        >
                            Edit
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => onDelete(repository)}
                        >
                            Delete
                        </Button>
                    </div>
                </li>
            ))}
        </ul>
    );
}
