import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { DialogFormField } from '@/components/dialog-form-field';
import { DialogFormFooter } from '@/components/dialog-form-footer';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    store as storeConnection,
    update as updateConnection,
} from '@/routes/connections';

type TConnectionData = App.Actions.AgentConnection.Data.ConnectionData;

export interface IConnectionFormDialogProps {
    connection: TConnectionData | null;
    open: boolean;
    onOpenChange(open: boolean): void;
}

/**
 * Connects an outside MCP server, or changes one. kviqi reads its tools
 * before saving, so it is only kept when it can be reached.
 */
export function ConnectionFormDialog({
    connection,
    open,
    onOpenChange,
}: IConnectionFormDialogProps) {
    const [signInWithOAuth, setSignInWithOAuth] = useState(false);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {connection
                            ? `Edit ${connection.name}`
                            : 'Add connection'}
                    </DialogTitle>
                    <DialogDescription>
                        An MCP server agents can use once you grant it to them.
                        kviqi calls it for them, so its token never leaves this
                        server.
                    </DialogDescription>
                </DialogHeader>
                {open ? (
                    <Form
                        {...(connection
                            ? updateConnection.form(connection.public_id)
                            : storeConnection.form())}
                        disableWhileProcessing
                        options={{ preserveScroll: true }}
                        onSuccess={() => {
                            toast.success(
                                connection
                                    ? 'Connection saved'
                                    : 'Connection added',
                            );
                            onOpenChange(false);
                        }}
                        className="grid gap-3.5"
                    >
                        {({ processing, errors }) => (
                            <>
                                <DialogFormField
                                    label="Name"
                                    htmlFor="connection-name"
                                    error={errors.name}
                                >
                                    <Input
                                        id="connection-name"
                                        name="name"
                                        defaultValue={connection?.name ?? ''}
                                        maxLength={60}
                                        placeholder="Shipping"
                                        required
                                        autoFocus
                                    />
                                </DialogFormField>
                                <DialogFormField
                                    label="MCP address"
                                    htmlFor="connection-url"
                                    error={errors.url}
                                >
                                    <Input
                                        id="connection-url"
                                        name="url"
                                        type="url"
                                        defaultValue={connection?.url ?? ''}
                                        placeholder="https://example.com/mcp"
                                        required
                                    />
                                </DialogFormField>
                                {connection ? null : (
                                    <div className="flex items-center gap-2">
                                        <input
                                            type="hidden"
                                            name="oauth"
                                            value={signInWithOAuth ? '1' : '0'}
                                        />
                                        <Checkbox
                                            id="connection-oauth"
                                            checked={signInWithOAuth}
                                            onCheckedChange={(checked) =>
                                                setSignInWithOAuth(
                                                    checked === true,
                                                )
                                            }
                                        />
                                        <Label
                                            htmlFor="connection-oauth"
                                            className="font-normal"
                                        >
                                            Sign in with OAuth instead of a
                                            token
                                        </Label>
                                    </div>
                                )}
                                {signInWithOAuth ||
                                connection?.auth === 'oauth' ? null : (
                                    <DialogFormField
                                        label="Bearer token"
                                        htmlFor="connection-token"
                                        hint={
                                            connection?.has_token
                                                ? 'A token is saved. Leave this empty to keep it.'
                                                : 'Leave empty if the server needs none.'
                                        }
                                        error={errors.token}
                                    >
                                        <Input
                                            id="connection-token"
                                            name="token"
                                            type="password"
                                            autoComplete="off"
                                        />
                                    </DialogFormField>
                                )}
                                <DialogFormFooter
                                    submitLabel={
                                        connection
                                            ? 'Save connection'
                                            : signInWithOAuth
                                              ? 'Add and sign in'
                                              : 'Add connection'
                                    }
                                    processing={processing}
                                    canSubmit
                                    onCancel={() => onOpenChange(false)}
                                />
                            </>
                        )}
                    </Form>
                ) : null}
            </DialogContent>
        </Dialog>
    );
}
