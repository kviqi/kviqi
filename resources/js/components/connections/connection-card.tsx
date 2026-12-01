import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { SettingsCard } from '@/components/settings/settings-card';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { ROUTINE_PERMISSION_LABELS } from '@/lib/routines';
import { refresh as refreshConnection, signIn } from '@/routes/connections';
import connectionGrants from '@/routes/connections/grants';
import connectionTools from '@/routes/connections/tools';

type TConnectionData = App.Actions.AgentConnection.Data.ConnectionData;
type TConnectionToolData = App.Actions.AgentConnection.Data.ConnectionToolData;
type TConnectionGranteeData =
    App.Actions.AgentConnection.Data.ConnectionGranteeData;
type TGranteeKind = 'agent' | 'runtime';

export interface IConnectionCardProps {
    connection: TConnectionData;
    grantees: App.Actions.AgentConnection.Data.ConnectionGranteesData;
    onEdit(connection: TConnectionData): void;
    onDelete(connection: TConnectionData): void;
}

/** One connection: its tools, which can be turned on or off, and who it is granted to. */
export function ConnectionCard({
    connection,
    grantees,
    onEdit,
    onDelete,
}: IConnectionCardProps) {
    const [isRefreshing, setIsRefreshing] = useState(false);

    const refresh = (): void => {
        router.post(
            refreshConnection.url(connection.public_id),
            {},
            {
                preserveScroll: true,
                onStart: () => setIsRefreshing(true),
                onFinish: () => setIsRefreshing(false),
            },
        );
    };

    return (
        <SettingsCard
            title={connection.name}
            description={<span className="break-all">{connection.url}</span>}
            action={
                <div className="flex shrink-0 gap-1">
                    {connection.auth === 'oauth' ? (
                        <Button variant="ghost" size="sm" asChild>
                            <a href={signIn.url(connection.public_id)}>
                                {connection.is_signed_in
                                    ? 'Sign in again'
                                    : 'Sign in'}
                            </a>
                        </Button>
                    ) : null}
                    <Button
                        variant="ghost"
                        size="sm"
                        disabled={isRefreshing}
                        onClick={refresh}
                    >
                        Refresh tools
                    </Button>
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => onEdit(connection)}
                    >
                        Edit
                    </Button>
                    <Button
                        variant="ghost"
                        size="sm"
                        className="text-destructive"
                        onClick={() => onDelete(connection)}
                    >
                        Remove
                    </Button>
                </div>
            }
        >
            <div className="grid gap-5 px-5 pb-5">
                {connection.refresh_error ? (
                    <p className="rounded-lg border border-destructive/40 p-3 text-[13px] text-destructive">
                        The tools couldn't be read last time:{' '}
                        {connection.refresh_error}
                    </p>
                ) : null}

                <div>
                    <h3 className="mb-2 text-[13px] font-medium text-muted-foreground">
                        Tools
                    </h3>
                    {connection.tools.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            The server offers no tools.
                        </p>
                    ) : (
                        <ul className="divide-y divide-border rounded-lg border">
                            {connection.tools.map((tool) => (
                                <ToolRow
                                    key={tool.name}
                                    connection={connection}
                                    tool={tool}
                                />
                            ))}
                        </ul>
                    )}
                </div>

                <div className="grid gap-5 sm:grid-cols-2">
                    <GranteeList
                        title="Agents"
                        kind="agent"
                        connection={connection}
                        options={grantees.agents}
                        granted={connection.agents}
                    />
                    <GranteeList
                        title="Runtimes (every agent on them)"
                        kind="runtime"
                        connection={connection}
                        options={grantees.runtimes}
                        granted={connection.runtimes}
                    />
                </div>
            </div>
        </SettingsCard>
    );
}

interface IToolRowProps {
    connection: TConnectionData;
    tool: TConnectionToolData;
}

function ToolRow({ connection, tool }: IToolRowProps) {
    const [isSaving, setIsSaving] = useState(false);
    const label = tool.title ?? tool.name;

    const change = (mode: App.Enums.RoutinePermission): void => {
        router.put(
            connectionTools.update.url(connection.public_id),
            { tool: tool.name, mode },
            {
                preserveScroll: true,
                onStart: () => setIsSaving(true),
                onError: () => toast.error('Could not change the tool'),
                onFinish: () => setIsSaving(false),
            },
        );
    };

    return (
        <li className="flex items-start gap-3 px-4 py-3">
            <div className="min-w-0 flex-1">
                <p className="text-sm font-medium">
                    {label}
                    {tool.is_read_only ? (
                        <span className="ml-2 text-[12px] font-normal text-muted-foreground">
                            Read-only
                        </span>
                    ) : null}
                </p>
                {tool.description ? (
                    <p className="mt-0.5 line-clamp-2 text-[13px] text-muted-foreground">
                        {tool.description}
                    </p>
                ) : null}
            </div>
            <Select
                value={tool.mode}
                onValueChange={(mode) =>
                    change(mode as App.Enums.RoutinePermission)
                }
                disabled={isSaving}
            >
                <SelectTrigger
                    aria-label={`What agents may do with ${label}`}
                    className="h-9 w-32 shrink-0"
                >
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {(
                        Object.keys(
                            ROUTINE_PERMISSION_LABELS,
                        ) as App.Enums.RoutinePermission[]
                    ).map((mode) => (
                        <SelectItem key={mode} value={mode}>
                            {ROUTINE_PERMISSION_LABELS[mode]}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </li>
    );
}

interface IGranteeListProps {
    title: string;
    kind: TGranteeKind;
    connection: TConnectionData;
    options: TConnectionGranteeData[];
    granted: TConnectionGranteeData[];
}

function GranteeList({
    title,
    kind,
    connection,
    options,
    granted,
}: IGranteeListProps) {
    const [savingId, setSavingId] = useState<string | null>(null);
    const grantedIds = new Set(granted.map((grantee) => grantee.public_id));

    const toggle = (grantee: TConnectionGranteeData): void => {
        const isGranted = grantedIds.has(grantee.public_id);
        const visitOptions = {
            preserveScroll: true,
            onStart: () => setSavingId(grantee.public_id),
            onError: () => toast.error('Could not change the grant'),
            onFinish: () => setSavingId(null),
        };
        const data = { [kind]: grantee.public_id };

        if (isGranted) {
            router.delete(connectionGrants.destroy.url(connection.public_id), {
                ...visitOptions,
                data,
            });
        } else {
            router.post(
                connectionGrants.store.url(connection.public_id),
                data,
                visitOptions,
            );
        }
    };

    return (
        <div>
            <h3 className="mb-2 text-[13px] font-medium text-muted-foreground">
                {title}
            </h3>
            {options.length === 0 ? (
                <p className="text-sm text-muted-foreground">None yet.</p>
            ) : (
                <ul className="grid gap-1">
                    {options.map((grantee) => {
                        const id = `grant-${connection.public_id}-${kind}-${grantee.public_id}`;

                        return (
                            <li
                                key={grantee.public_id}
                                className="flex min-h-9 items-center gap-2.5"
                            >
                                <Checkbox
                                    id={id}
                                    checked={grantedIds.has(grantee.public_id)}
                                    disabled={savingId === grantee.public_id}
                                    onCheckedChange={() => toggle(grantee)}
                                />
                                <label htmlFor={id} className="text-sm">
                                    {grantee.name}
                                </label>
                            </li>
                        );
                    })}
                </ul>
            )}
        </div>
    );
}
