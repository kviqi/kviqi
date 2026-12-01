import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { RepositoryCommandsField } from '@/components/repositories/repository-commands-field';
import { RepositoryNameFields } from '@/components/repositories/repository-name-fields';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import type { TGitHubRepositoryData } from '@/hooks/use-github-repository-suggestions';
import { commandLines } from '@/lib/repository-form';
import {
    store as storeRepository,
    update as updateRepository,
} from '@/routes/repositories';

export type TRepositoryData = App.Actions.Repository.Data.RepositoryData;

export interface IRepositoryFormDialogProps {
    repository: TRepositoryData | null;
    open: boolean;
    /** GitHub repositories offered when adding one. */
    suggestions: TGitHubRepositoryData[];
    suggestionsHint: string | null;
    onOpenChange(open: boolean): void;
}

export function RepositoryFormDialog({
    repository,
    open,
    suggestions,
    suggestionsHint,
    onOpenChange,
}: IRepositoryFormDialogProps) {
    const onClose = (): void => onOpenChange(false);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {repository ? 'Edit repository' : 'Add repository'}
                    </DialogTitle>
                    <DialogDescription>
                        Commands are kept here, not in the repository, so an
                        agent or a pull request cannot change them.
                    </DialogDescription>
                </DialogHeader>
                <Form
                    key={repository?.public_id ?? 'new'}
                    {...(repository
                        ? updateRepository.form(repository.public_id)
                        : storeRepository.form())}
                    transform={(data) => ({
                        ...data,
                        setup_commands: commandLines(data.setup_commands),
                        test_commands: commandLines(data.test_commands),
                    })}
                    options={{ preserveScroll: true }}
                    disableWhileProcessing
                    onSuccess={onClose}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <RepositoryNameFields
                                repository={repository}
                                suggestions={suggestions}
                                hint={suggestionsHint}
                                errors={errors}
                            />

                            <div className="grid gap-2">
                                <Label htmlFor="repository-remote-url">
                                    Remote URL (optional)
                                </Label>
                                <Input
                                    id="repository-remote-url"
                                    name="remote_url"
                                    defaultValue={
                                        repository?.custom_remote_url ?? ''
                                    }
                                    placeholder={
                                        repository?.remote_url ??
                                        'Defaults to the GitHub URL'
                                    }
                                    autoComplete="off"
                                />
                                <InputError message={errors.remote_url} />
                            </div>

                            <RepositoryCommandsField
                                name="setup_commands"
                                label="Setup commands"
                                help="Run once, when an agent's working copy is created. One per line."
                                placeholder="composer install"
                                defaultValue={repository?.setup_commands ?? []}
                                errors={errors}
                            />

                            <RepositoryCommandsField
                                name="test_commands"
                                label="Test commands"
                                help="The only commands an agent may run to check its work. One per line."
                                placeholder="php artisan test --compact"
                                defaultValue={repository?.test_commands ?? []}
                                errors={errors}
                            />

                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={onClose}
                                    disabled={processing}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing ? <Spinner /> : null}
                                    {repository ? 'Save' : 'Add'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
