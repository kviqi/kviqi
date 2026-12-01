import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { ConnectionCard } from '@/components/connections/connection-card';
import { ConnectionFormDialog } from '@/components/connections/connection-form-dialog';
import { DeleteConnectionDialog } from '@/components/connections/delete-connection-dialog';
import { SettingsPageHeader } from '@/components/settings/settings-page-header';
import { Button } from '@/components/ui/button';
import { edit as editAiSettings } from '@/routes/ai-settings';
import { index as connectionsIndex } from '@/routes/connections';

type TConnectionData = App.Actions.AgentConnection.Data.ConnectionData;

export interface IConnectionsPageProps {
    connections: TConnectionData[];
    grantees: App.Actions.AgentConnection.Data.ConnectionGranteesData;
}

/**
 * Outside MCP servers the stack connects, and which agents and runtimes may
 * use them. Agents without a grant can't see a connection's tools.
 */
export default function Connections({
    connections,
    grantees,
}: IConnectionsPageProps) {
    const [formConnection, setFormConnection] = useState<
        TConnectionData | 'new' | null
    >(null);
    const [deleting, setDeleting] = useState<TConnectionData | null>(null);

    return (
        <>
            <Head title="Connections" />

            <SettingsPageHeader
                title="Connections"
                description="MCP servers your agents can use. Grant one to an agent, or to a runtime so every agent on it gets it. Read-only tools start on, and the rest off."
                action={
                    <Button
                        className="min-h-11 sm:min-h-9"
                        onClick={() => setFormConnection('new')}
                    >
                        Add connection
                    </Button>
                }
            />

            {connections.length === 0 ? (
                <p className="rounded-lg border border-dashed p-6 text-sm text-muted-foreground">
                    No connections yet. Add an MCP server, such as your shipping
                    or contracts service, to give agents its tools.
                </p>
            ) : (
                connections.map((connection) => (
                    <ConnectionCard
                        key={connection.public_id}
                        connection={connection}
                        grantees={grantees}
                        onEdit={setFormConnection}
                        onDelete={setDeleting}
                    />
                ))
            )}

            <ConnectionFormDialog
                connection={formConnection === 'new' ? null : formConnection}
                open={formConnection !== null}
                onOpenChange={(open) => (open ? null : setFormConnection(null))}
            />
            <DeleteConnectionDialog
                connection={deleting}
                onOpenChange={(open) => (open ? null : setDeleting(null))}
            />
        </>
    );
}

Connections.layout = {
    breadcrumbs: [
        { title: 'Stack settings', href: editAiSettings() },
        { title: 'Connections', href: connectionsIndex() },
    ],
};
