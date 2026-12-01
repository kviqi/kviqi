import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { DialogFormField } from '@/components/dialog-form-field';
import { SettingsCard } from '@/components/settings/settings-card';
import { SharedRuntimeCheckbox } from '@/components/settings/shared-runtime-checkbox';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { store as storeApiMachine } from '@/routes/runtimes/api';

type TApiProvider = Extract<
    App.Enums.AiProvider,
    'openai' | 'openrouter' | 'anthropic'
>;

/** The providers an API machine can use, and where to get a key. */
const PROVIDERS: Record<TApiProvider, { label: string; keysUrl: string }> = {
    anthropic: {
        label: 'Anthropic',
        keysUrl: 'https://console.anthropic.com/settings/keys',
    },
    openai: {
        label: 'OpenAI',
        keysUrl: 'https://platform.openai.com/api-keys',
    },
    openrouter: {
        label: 'OpenRouter',
        keysUrl: 'https://openrouter.ai/keys',
    },
};

export interface IApiMachineCardProps {
    /** Whether you may add one the whole stack shares. */
    canShare: boolean;
}

/**
 * Adds an API machine: kviqi's own server runs general agents with an
 * OpenAI, OpenRouter or Anthropic key, so they need no machine of yours.
 */
export function ApiMachineCard({ canShare }: IApiMachineCardProps) {
    const [provider, setProvider] = useState<TApiProvider>('anthropic');
    const [shared, setShared] = useState(false);
    const current = PROVIDERS[provider];

    return (
        <SettingsCard
            title="API machine"
            description="Run general agents on kviqi's own server with an API key, billed to your provider account. They read and write in kviqi with the same tools and approvals as on a machine, but can't use files or commands. Coding and review agents need a real machine."
        >
            <Form
                {...storeApiMachine.form()}
                disableWhileProcessing
                resetOnSuccess
                className="grid gap-3.5 px-5 pb-5"
            >
                {({ processing, errors }) => (
                    <>
                        <input type="hidden" name="provider" value={provider} />
                        <DialogFormField
                            label="Provider"
                            htmlFor="api-machine-provider"
                            error={errors.provider}
                        >
                            <Select
                                value={provider}
                                onValueChange={(value) =>
                                    setProvider(value as TApiProvider)
                                }
                            >
                                <SelectTrigger
                                    id="api-machine-provider"
                                    className="h-11 w-full rounded-lg sm:h-[38px]"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {(
                                        Object.keys(PROVIDERS) as TApiProvider[]
                                    ).map((value) => (
                                        <SelectItem key={value} value={value}>
                                            {PROVIDERS[value].label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </DialogFormField>
                        <DialogFormField
                            label="API key"
                            htmlFor="api-machine-key"
                            hint={`Stored encrypted, and never shown again. Create one at ${current.keysUrl}.`}
                            error={errors.api_key}
                        >
                            <Input
                                id="api-machine-key"
                                name="api_key"
                                type="password"
                                autoComplete="off"
                                required
                            />
                        </DialogFormField>
                        <DialogFormField
                            label="Default model"
                            htmlFor="api-machine-model"
                            hint="For agents that don't pick their own. Leave empty for the provider's default."
                            error={errors.default_model}
                        >
                            <Input
                                id="api-machine-model"
                                name="default_model"
                                placeholder={`${current.label}'s default`}
                                autoComplete="off"
                            />
                        </DialogFormField>
                        <SharedRuntimeCheckbox
                            id="api-machine-shared"
                            canShare={canShare}
                            checked={shared}
                            onChange={setShared}
                            error={errors.shared}
                        />
                        <Button
                            type="submit"
                            disabled={processing}
                            className="justify-self-start"
                        >
                            {processing ? <Spinner /> : null}
                            Add API machine
                        </Button>
                    </>
                )}
            </Form>
        </SettingsCard>
    );
}
