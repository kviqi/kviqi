import type { Page } from '@inertiajs/core';
import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { CopyField } from '@/components/copy-field';
import { ApiTokenList } from '@/components/settings/connect-ai/api-token-list';
import { SettingsCard } from '@/components/settings/settings-card';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { store as storeApiToken } from '@/routes/api-tokens';

type TApiTokenData = App.Actions.ApiToken.Data.ApiTokenData;

export interface IClaudeCodeCardProps {
    serverUrl: string;
    apiTokens: TApiTokenData[];
}

/** The `claude mcp add` command for Claude Code and scripts, with a personal API token. */
export function ClaudeCodeCard({ serverUrl, apiTokens }: IClaudeCodeCardProps) {
    const [newToken, setNewToken] = useState<string | null>(null);

    const command = `claude mcp add --transport http kviqi ${serverUrl} --header "Authorization: Bearer ${newToken ?? '<token>'}"`;

    return (
        <SettingsCard
            title="Claude Code and scripts"
            description="Use a personal API token. It is you, so keep it secret, and delete it when you stop using it."
        >
            <div className="grid gap-4 px-5 pb-5">
                {newToken === null ? (
                    <Form
                        {...storeApiToken.form()}
                        options={{ only: ['settings'], preserveScroll: true }}
                        onSuccess={(page: Page) =>
                            setNewToken(
                                (page.flash as { api_token: string }).api_token,
                            )
                        }
                        disableWhileProcessing
                    >
                        {({ processing }) => (
                            <>
                                <input
                                    type="hidden"
                                    name="name"
                                    value="Claude Code"
                                />
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="min-h-11 w-fit sm:min-h-9"
                                >
                                    {processing ? <Spinner /> : null}
                                    Make a token and command
                                </Button>
                            </>
                        )}
                    </Form>
                ) : null}

                <CopyField
                    label="Command"
                    hint={
                        newToken === null
                            ? undefined
                            : 'Run this where you use Claude Code. The token is shown only now.'
                    }
                    value={command}
                />

                <ApiTokenList apiTokens={apiTokens} />
            </div>
        </SettingsCard>
    );
}
