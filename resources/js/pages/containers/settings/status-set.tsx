import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { StatusSetSelect } from '@/components/containers/status-set-select';
import type { TContainerData } from '@/components/containers/types';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useSidebarData } from '@/hooks/use-sidebar-data';
import { update } from '@/routes/containers';

interface IContainerStatusSetPageProps {
    container: TContainerData;
}

export default function ContainerStatusSetSettings({
    container,
}: IContainerStatusSetPageProps) {
    return (
        <ContainerStatusSetForm
            key={`${container.public_id}:${container.status_set.key}`}
            container={container}
        />
    );
}

function ContainerStatusSetForm({ container }: IContainerStatusSetPageProps) {
    const { statusSets } = useSidebarData();
    const [statusSetKey, setStatusSetKey] = useState(container.status_set.key);

    return (
        <>
            <Head title={`${container.name} status set`} />
            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Status set"
                    description="The statuses tasks in this container can use."
                />
                <Form
                    {...update.form(container.public_id)}
                    disableWhileProcessing
                    onSuccess={() => toast.success('Status set saved')}
                    className="space-y-8"
                >
                    {({ processing, errors }) => (
                        <>
                            <input
                                type="hidden"
                                name="name"
                                value={container.name}
                            />
                            <input
                                type="hidden"
                                name="description"
                                value={container.description ?? ''}
                            />
                            <input
                                type="hidden"
                                name="start_date"
                                value={container.start_date ?? ''}
                            />
                            <input
                                type="hidden"
                                name="end_date"
                                value={container.end_date ?? ''}
                            />

                            <div className="grid gap-2">
                                <Label>Status set</Label>
                                <StatusSetSelect
                                    statusSets={statusSets}
                                    value={statusSetKey}
                                    onChange={setStatusSetKey}
                                    disabled={statusSets.length === 0}
                                />
                                <input
                                    type="hidden"
                                    name="status_set_key"
                                    value={statusSetKey}
                                />
                                <InputError message={errors.status_set_key} />
                                <Label htmlFor="new-status-set-name">
                                    New status set
                                </Label>
                                <Input
                                    id="new-status-set-name"
                                    name="new_status_set_name"
                                    placeholder="Leave blank to keep the set above"
                                />
                                <p className="text-sm text-muted-foreground">
                                    A new set is saved for the whole stack, so
                                    other containers can use it. Tasks already
                                    here move to the closest status in the set
                                    you choose.
                                </p>
                                <InputError
                                    message={errors.new_status_set_name}
                                />
                            </div>

                            <Button
                                type="submit"
                                disabled={processing || statusSets.length === 0}
                            >
                                {processing ? <Spinner /> : null}
                                Save status set
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
