import { Form, router } from '@inertiajs/react';
import { useEffect } from 'react';
import InputError from '@/components/input-error';
import { SettingsCard } from '@/components/settings/settings-card';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import type { RouteFormDefinition } from '@/wayfinder';

export interface IExportPanelProps {
    title: string;
    description: string;
    exports: App.Actions.Export.Data.ExportData[];
    start: RouteFormDefinition<'post'>;
}

const POLL_INTERVAL_MS = 5000;

const STATUS_LABELS: Record<App.Enums.ExportStatus, string> = {
    queued: 'Queued',
    building: 'Building',
    ready: 'Ready',
    failed: 'Failed',
};

function formatSize(bytes: number | null): string {
    if (bytes === null) {
        return '';
    }

    if (bytes < 1024 * 1024) {
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function formatDate(iso: string): string {
    return new Date(iso).toLocaleString();
}

/**
 * Starts an export and lists the recent ones with their status and download link. The zip is
 * built in the background and its link is emailed too.
 */
export function ExportPanel({
    title,
    description,
    exports,
    start,
}: IExportPanelProps) {
    const isRunning = exports.some(
        (item) => item.status === 'queued' || item.status === 'building',
    );

    // While an export is being built, check on it now and then, so it turns ready without a reload.
    useEffect(() => {
        if (!isRunning) {
            return;
        }

        const timer = window.setInterval(() => {
            router.reload({ only: ['exports'] });
        }, POLL_INTERVAL_MS);

        return () => window.clearInterval(timer);
    }, [isRunning]);

    return (
        <SettingsCard
            title={title}
            description={description}
            action={
                <Form {...start} options={{ preserveScroll: true }}>
                    {({ processing, errors }) => (
                        <div className="flex flex-col items-end gap-1">
                            <Button
                                type="submit"
                                size="sm"
                                disabled={processing || isRunning}
                            >
                                {processing && <Spinner />}
                                Start export
                            </Button>
                            <InputError message={errors.export} />
                        </div>
                    )}
                </Form>
            }
        >
            <div className="px-5 pb-4">
                {exports.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No exports yet.
                    </p>
                ) : (
                    <ul className="divide-y text-sm">
                        {exports.map((item) => (
                            <li
                                key={item.id}
                                className="flex items-center justify-between gap-4 py-2"
                            >
                                <div className="min-w-0">
                                    <div className="font-medium">
                                        {formatDate(item.created_at)}
                                        <span className="ml-2 text-muted-foreground">
                                            {STATUS_LABELS[item.status]}
                                            {item.size !== null &&
                                                ` · ${formatSize(item.size)}`}
                                        </span>
                                    </div>
                                    <div className="truncate text-xs text-muted-foreground">
                                        {item.error ??
                                            `Started by ${item.started_by}${item.expires_at ? ` · available until ${formatDate(item.expires_at)}` : ''}`}
                                    </div>
                                </div>
                                {item.download_url && (
                                    <Button
                                        asChild
                                        size="sm"
                                        variant="outline"
                                        className="shrink-0"
                                    >
                                        <a href={item.download_url}>Download</a>
                                    </Button>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </SettingsCard>
    );
}
