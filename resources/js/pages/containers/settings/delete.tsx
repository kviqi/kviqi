import { Form, Head, Link } from '@inertiajs/react';
import { toast } from 'sonner';
import type { TContainerData } from '@/components/containers/types';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { destroy } from '@/routes/containers';
import { settings as sprintSeriesSettings } from '@/routes/sprint-series';

interface IContainerDeletePageProps {
    container: TContainerData;
}

/**
 * Delete a container. A series backlog can't be deleted on its own, so its
 * page points to deleting the whole series instead.
 */
export default function ContainerDeleteSettings({
    container,
}: IContainerDeletePageProps) {
    const series = container.sprint_series;
    const isSeriesBacklog =
        series !== null && series !== undefined && container.type !== 'sprint';

    if (isSeriesBacklog) {
        return (
            <>
                <Head title={`Delete ${container.name}`} />
                <div className="space-y-6">
                    <Heading
                        variant="small"
                        title="Delete"
                        description={`This is the backlog of ${series.name}, so it can't be deleted on its own. Deleting the series deletes its backlog and every sprint in it.`}
                    />
                    <Button variant="destructive" asChild>
                        <Link href={sprintSeriesSettings(series.public_id)}>
                            Delete the series in its settings
                        </Link>
                    </Button>
                </div>
            </>
        );
    }

    return (
        <>
            <Head title={`Delete ${container.name}`} />
            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Delete"
                    description="Move or delete its tasks first. A container that still has tasks cannot be deleted."
                />
                <Form
                    {...destroy.form(container.public_id)}
                    disableWhileProcessing
                    onError={() =>
                        toast.error('Could not delete this container')
                    }
                    onSuccess={() => toast.success('Container deleted')}
                >
                    {({ processing, errors }) => (
                        <div className="space-y-4">
                            <InputError message={errors.container} />
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={processing}
                            >
                                {processing ? <Spinner /> : null}
                                Delete {container.name}
                            </Button>
                        </div>
                    )}
                </Form>
                {series ? (
                    <p className="text-sm text-muted-foreground">
                        This sprint is part of {series.name}. To delete the
                        series with its backlog and every sprint, go to{' '}
                        <Link
                            href={sprintSeriesSettings(series.public_id)}
                            className="underline underline-offset-4"
                        >
                            its settings
                        </Link>
                        .
                    </p>
                ) : null}
            </div>
        </>
    );
}
