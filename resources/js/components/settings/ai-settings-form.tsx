import { Form } from '@inertiajs/react';
import { useState } from 'react';
import type {
    TAiProvider,
    TAiSettingsPage,
} from '@/components/dashboard/standup-types';
import InputError from '@/components/input-error';
import { AiModelField } from '@/components/settings/ai-model-field';
import { AiProviderSelect } from '@/components/settings/ai-provider-select';
import { SettingsCard, SettingsRow } from '@/components/settings/settings-card';
import { SettingsSaveFooter } from '@/components/settings/settings-save-footer';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { update as updateAiSettings } from '@/routes/ai-settings';

export interface IAiSettingsFormProps {
    page: TAiSettingsPage;
}

export function AiSettingsForm({ page }: IAiSettingsFormProps) {
    const { settings, providers } = page;
    const [enabled, setEnabled] = useState(settings.enabled);
    const [provider, setProvider] = useState<TAiProvider>(settings.provider);
    const [model, setModel] = useState(settings.model);
    const hasChangedChoices =
        enabled !== settings.enabled ||
        provider !== settings.provider ||
        model !== settings.model;

    const handleProviderChange = (value: string): void => {
        const nextProvider = value as TAiProvider;
        const option = providers.find((item) => item.value === nextProvider);
        setProvider(nextProvider);

        if (option && !option.models.includes(model)) {
            setModel(option.models[0] ?? '');
        }
    };

    const discardChoices = (): void => {
        setEnabled(settings.enabled);
        setProvider(settings.provider);
        setModel(settings.model);
    };

    return (
        <Form
            {...updateAiSettings.form()}
            options={{ preserveScroll: true }}
            resetOnSuccess={['api_key']}
            setDefaultsOnSuccess
        >
            {({ processing, errors, isDirty, recentlySuccessful, reset }) => (
                <SettingsCard
                    as="div"
                    title="Standup AI"
                    description="The provider, model and key used for standup summaries."
                >
                    <input type="hidden" name="provider" value={provider} />
                    <input type="hidden" name="model" value={model} />
                    <input
                        type="hidden"
                        name="enabled"
                        value={enabled ? '1' : '0'}
                    />

                    <SettingsRow
                        label="Standup AI"
                        hint="Members can make standup summaries on the dashboard"
                        htmlFor="ai-enabled"
                    >
                        <div className="flex min-h-11 items-center gap-3 sm:min-h-[38px]">
                            <Checkbox
                                id="ai-enabled"
                                checked={enabled}
                                onCheckedChange={(checked) =>
                                    setEnabled(checked === true)
                                }
                            />
                            <span className="text-sm">
                                {enabled ? 'On' : 'Off'}
                            </span>
                        </div>
                        <InputError message={errors.enabled} />
                    </SettingsRow>

                    <SettingsRow label="Provider" htmlFor="ai-provider">
                        <AiProviderSelect
                            id="ai-provider"
                            providers={providers}
                            value={provider}
                            onChange={handleProviderChange}
                        />
                        <InputError
                            className="mt-1.5"
                            message={errors.provider}
                        />
                    </SettingsRow>

                    <SettingsRow label="Model" htmlFor="ai-model">
                        <AiModelField
                            id="ai-model"
                            provider={provider}
                            providerOption={
                                providers.find(
                                    (option) => option.value === provider,
                                ) ?? providers[0]
                            }
                            model={model}
                            onChange={setModel}
                        />
                        <InputError className="mt-1.5" message={errors.model} />
                    </SettingsRow>

                    <SettingsRow
                        label="API key"
                        hint="Never shown again after you save"
                        htmlFor="ai-api-key"
                    >
                        <Input
                            id="ai-api-key"
                            name="api_key"
                            type="password"
                            autoComplete="off"
                            placeholder={
                                settings.has_api_key
                                    ? 'Key saved. Enter a new key to replace it'
                                    : 'Paste your provider API key'
                            }
                        />
                        <InputError
                            className="mt-1.5"
                            message={errors.api_key}
                        />
                    </SettingsRow>

                    <SettingsSaveFooter
                        isDirty={isDirty || hasChangedChoices}
                        processing={processing}
                        recentlySuccessful={recentlySuccessful}
                        onDiscard={() => {
                            reset();
                            discardChoices();
                        }}
                    />
                </SettingsCard>
            )}
        </Form>
    );
}
