import { Form, router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { link, unlink } from '@/routes/containers/repository';

export interface IContainerRepositoryPickerProps {
    containerPublicId: string;
    containerRepository: App.Actions.Repository.Data.ContainerRepositoryData;
}

export function ContainerRepositoryPicker({
    containerPublicId,
    containerRepository,
}: IContainerRepositoryPickerProps) {
    const linked = containerRepository.repository;
    const [repositoryPublicId, setRepositoryPublicId] = useState(
        linked?.public_id ?? '',
    );
    const [isUnlinking, setIsUnlinking] = useState(false);

    const handleUnlink = (): void => {
        setIsUnlinking(true);

        router.delete(unlink.url(containerPublicId), {
            preserveScroll: true,
            onError: () => toast.error('Could not unlink the repository'),
            onFinish: () => setIsUnlinking(false),
        });
    };

    return (
        <Form
            {...link.form(containerPublicId)}
            options={{ preserveScroll: true }}
            disableWhileProcessing
            className="space-y-4"
        >
            {({ processing, errors }) => (
                <>
                    <input
                        type="hidden"
                        name="repository_public_id"
                        value={repositoryPublicId}
                    />

                    <div className="grid gap-2">
                        <Label htmlFor="container-repository">Repository</Label>
                        <Select
                            value={repositoryPublicId}
                            onValueChange={setRepositoryPublicId}
                        >
                            <SelectTrigger
                                id="container-repository"
                                className="w-full"
                            >
                                <SelectValue placeholder="Pick a repository" />
                            </SelectTrigger>
                            <SelectContent>
                                {containerRepository.repositories.map(
                                    (repository) => (
                                        <SelectItem
                                            key={repository.public_id}
                                            value={repository.public_id}
                                        >
                                            {repository.name} ·{' '}
                                            {repository.default_branch}
                                        </SelectItem>
                                    ),
                                )}
                            </SelectContent>
                        </Select>
                        <p className="text-sm text-muted-foreground">
                            {linked
                                ? `Linked to ${linked.name}.`
                                : 'No repository linked yet.'}
                        </p>
                        <InputError message={errors.repository_public_id} />
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="submit"
                            disabled={
                                processing ||
                                repositoryPublicId === '' ||
                                repositoryPublicId === linked?.public_id
                            }
                        >
                            {processing ? <Spinner /> : null}
                            Link repository
                        </Button>
                        {linked ? (
                            <Button
                                type="button"
                                variant="outline"
                                disabled={processing || isUnlinking}
                                onClick={handleUnlink}
                            >
                                {isUnlinking ? <Spinner /> : null}
                                Unlink
                            </Button>
                        ) : null}
                    </div>
                </>
            )}
        </Form>
    );
}
