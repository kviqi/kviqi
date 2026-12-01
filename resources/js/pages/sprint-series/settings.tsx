import { Form, Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { StatusSetSelect } from '@/components/containers/status-set-select';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { Spinner } from '@/components/ui/spinner';
import { useSidebarData } from '@/hooks/use-sidebar-data';
import { unwrapDataList } from '@/lib/container-task-board-query';
import { show as showContainer } from '@/routes/containers';
import { destroy, settings, update } from '@/routes/sprint-series';

type TSprintSeriesData = App.Actions.SprintSeries.Data.SprintSeriesData;
type TSprintSeriesContainerData =
    App.Actions.SprintSeries.Data.SprintSeriesContainerData;

interface ISprintSeriesSettingsPageProps {
    sprint_series: TSprintSeriesData;
    containers:
        | TSprintSeriesContainerData[]
        | { data: TSprintSeriesContainerData[] };
}

/**
 * A sprint series' settings: its name, how long new sprints are, its status
 * set, its backlog and sprints, and deleting it with all of them.
 */
export default function SprintSeriesSettings({
    sprint_series: series,
    containers: containerList,
}: ISprintSeriesSettingsPageProps) {
    const containers = unwrapDataList(containerList);
    const backlog =
        containers.find((container) => container.is_backlog) ?? null;

    setLayoutProps({
        breadcrumbs: [
            ...(backlog !== null
                ? [
                      {
                          title: backlog.name,
                          ...(backlog.can_open
                              ? {
                                    href: showContainer(backlog.public_id),
                                }
                              : {}),
                      },
                  ]
                : []),
            {
                title: `${series.name} settings`,
                href: settings(series.public_id),
            },
        ],
    });

    return (
        <>
            <Head title={`${series.name} settings`} />
            <div className="max-w-xl space-y-12 px-4 py-6">
                <Heading
                    title={series.name}
                    description="Settings for this sprint series, its backlog and its sprints"
                />

                <SeriesDetailsForm
                    key={`${series.public_id}:${series.name}:${series.length_days}`}
                    series={series}
                />

                <SeriesStatusSetForm
                    key={`${series.public_id}:${series.status_set.key}`}
                    series={series}
                />

                <SeriesContainers containers={containers} />

                <Separator />

                <DeleteSeries series={series} containers={containers} />
            </div>
        </>
    );
}

function SeriesDetailsForm({ series }: { series: TSprintSeriesData }) {
    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title="Settings"
                description="Its name, and how long sprints made from now on are. Sprints that already exist keep their dates."
            />
            <Form
                {...update.form(series.public_id)}
                disableWhileProcessing
                onSuccess={() => toast.success('Series settings saved')}
                className="space-y-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="sprint-series-name">Name</Label>
                            <Input
                                id="sprint-series-name"
                                name="name"
                                defaultValue={series.name}
                                required
                            />
                            <InputError message={errors.name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="sprint-series-length">
                                Sprint length in days
                            </Label>
                            <Input
                                id="sprint-series-length"
                                name="length_days"
                                type="number"
                                min={1}
                                max={365}
                                defaultValue={series.length_days}
                                required
                            />
                            <InputError message={errors.length_days} />
                        </div>

                        <Button type="submit" disabled={processing}>
                            {processing ? <Spinner /> : null}
                            Save settings
                        </Button>
                    </>
                )}
            </Form>
        </div>
    );
}

function SeriesStatusSetForm({ series }: { series: TSprintSeriesData }) {
    const { statusSets } = useSidebarData();
    const [statusSetKey, setStatusSetKey] = useState(series.status_set.key);

    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title="Status set"
                description="The statuses tasks in this series' sprints can use. The backlog keeps its own."
            />
            <Form
                {...update.form(series.public_id)}
                disableWhileProcessing
                onSuccess={() => toast.success('Status set saved')}
                className="space-y-6"
            >
                {({ processing, errors }) => (
                    <>
                        <input type="hidden" name="name" value={series.name} />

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
                            <p className="text-sm text-muted-foreground">
                                New sprints, and sprints that haven't ended, use
                                the set you choose. Their tasks move to the
                                closest status in it. Ended sprints keep theirs.
                            </p>
                            <InputError message={errors.status_set_key} />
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
    );
}

function SeriesContainers({
    containers,
}: {
    containers: TSprintSeriesContainerData[];
}) {
    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title="Backlog and sprints"
                description="Everything in this series. A container you can open links to its tasks."
            />
            <ul className="divide-y divide-border rounded-md border border-border">
                {containers.map((container) => (
                    <li
                        key={container.public_id}
                        className="flex items-center justify-between gap-4 px-3 py-2 text-sm"
                    >
                        <span className="min-w-0">
                            <ContainerName container={container} />
                            <span className="block text-muted-foreground">
                                {describeContainer(container)}
                            </span>
                        </span>
                        <span className="shrink-0 text-muted-foreground">
                            {taskCountLabel(container.task_count)}
                        </span>
                    </li>
                ))}
            </ul>
        </div>
    );
}

function DeleteSeries({
    series,
    containers,
}: {
    series: TSprintSeriesData;
    containers: TSprintSeriesContainerData[];
}) {
    const [isConfirming, setIsConfirming] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const blocking = containers.filter((container) => container.task_count > 0);

    const handleDelete = (): void => {
        setIsDeleting(true);
        setError(null);

        router.delete(destroy.url(series.public_id), {
            onSuccess: () => {
                toast.success('Sprint series deleted');
                setIsConfirming(false);
            },
            onError: (errors) => {
                setError(
                    errors.sprint_series ?? 'Could not delete this series',
                );
                setIsConfirming(false);
            },
            onFinish: () => setIsDeleting(false),
        });
    };

    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title="Delete"
                description="Deleting the series deletes its backlog and every sprint in it. Move or delete their tasks first: a series that still has tasks cannot be deleted."
            />

            {blocking.length > 0 ? (
                <div className="space-y-2 text-sm">
                    <p>These still have tasks:</p>
                    <ul className="list-disc space-y-1 pl-5">
                        {blocking.map((container) => (
                            <li key={container.public_id}>
                                <ContainerName container={container} />{' '}
                                <span className="text-muted-foreground">
                                    · {taskCountLabel(container.task_count)}
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>
            ) : null}

            <InputError message={error ?? undefined} />

            <Button
                type="button"
                variant="destructive"
                disabled={blocking.length > 0 || isDeleting}
                onClick={() => setIsConfirming(true)}
            >
                Delete {series.name}
            </Button>

            <ConfirmDestructiveDialog
                open={isConfirming}
                onOpenChange={setIsConfirming}
                title={`Delete ${series.name}?`}
                description={`This deletes its backlog and all ${sprintCountLabel(containers)} in it. This cannot be undone.`}
                confirmLabel="Delete series"
                isProcessing={isDeleting}
                onConfirm={handleDelete}
            />
        </div>
    );
}

function ContainerName({
    container,
}: {
    container: TSprintSeriesContainerData;
}) {
    if (!container.can_open) {
        return <span className="font-medium">{container.name}</span>;
    }

    return (
        <Link
            href={showContainer(container.public_id)}
            className="font-medium hover:underline"
        >
            {container.name}
        </Link>
    );
}

function describeContainer(container: TSprintSeriesContainerData): string {
    if (container.is_backlog) {
        return 'Backlog';
    }

    const dates = [container.start_date, container.end_date]
        .filter((date) => date !== null)
        .join(' – ');

    return container.is_ended ? `${dates} · ended` : dates;
}

function taskCountLabel(count: number): string {
    return count === 1 ? '1 task' : `${count} tasks`;
}

function sprintCountLabel(containers: TSprintSeriesContainerData[]): string {
    const count = containers.filter(
        (container) => !container.is_backlog,
    ).length;

    return count === 1 ? '1 sprint' : `${count} sprints`;
}
