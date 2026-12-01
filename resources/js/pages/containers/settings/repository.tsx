import { Head, usePage } from '@inertiajs/react';
import { ContainerRepositoryPicker } from '@/components/containers/container-repository-picker';
import type { TContainerData } from '@/components/containers/types';
import Heading from '@/components/heading';
import TextLink from '@/components/text-link';
import { canManageStack } from '@/lib/can-manage-stack';
import { index as repositoriesIndex } from '@/routes/repositories';
import type { Auth } from '@/types';

type TContainerRepositoryData =
    App.Actions.Repository.Data.ContainerRepositoryData;

interface IContainerRepositoryPageProps {
    container: TContainerData;
    container_repository: TContainerRepositoryData;
}

export default function ContainerRepositorySettings({
    container,
    container_repository: containerRepository,
}: IContainerRepositoryPageProps) {
    const { auth } = usePage<{ auth: Auth }>().props;

    return (
        <>
            <Head title={`${container.name} repository`} />
            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Repository"
                    description="The GitHub repository agents may branch from and open pull requests on for tasks here."
                />

                {containerRepository.repositories.length === 0 ? (
                    <div className="rounded-lg border border-dashed border-border p-6 text-sm">
                        <p className="font-medium text-foreground">
                            No repositories in this stack yet
                        </p>
                        <p className="mt-2 text-muted-foreground">
                            {canManageStack(auth.user) ? (
                                <>
                                    Add one on the{' '}
                                    <TextLink href={repositoriesIndex()}>
                                        Repositories page
                                    </TextLink>
                                    , then link it here.
                                </>
                            ) : (
                                'Ask a stack admin to add one, then link it here.'
                            )}
                        </p>
                    </div>
                ) : (
                    <ContainerRepositoryPicker
                        key={containerRepository.repository?.public_id ?? ''}
                        containerPublicId={container.public_id}
                        containerRepository={containerRepository}
                    />
                )}
            </div>
        </>
    );
}
