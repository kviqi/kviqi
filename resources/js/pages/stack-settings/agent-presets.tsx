import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { DeletePresetDialog } from '@/components/personality-presets/delete-preset-dialog';
import { PresetFormDialog } from '@/components/personality-presets/preset-form-dialog';
import { SettingsCard } from '@/components/settings/settings-card';
import { SettingsPageHeader } from '@/components/settings/settings-page-header';
import { Button } from '@/components/ui/button';
import { edit as editAiSettings } from '@/routes/ai-settings';
import { index as presetsIndex } from '@/routes/personality-presets';

type TPersonalityPresetData =
    App.Actions.PersonalityPreset.Data.PersonalityPresetData;

export interface IAgentPresetsPageProps {
    personality_presets: App.Actions.PersonalityPreset.Data.PersonalityPresetsData;
}

/**
 * The workspace's personality presets, which anyone here can start an agent's
 * instructions from, beside kviqi's own.
 */
export default function AgentPresets({
    personality_presets: { built_in: builtInPresets, workspace: presets },
}: IAgentPresetsPageProps) {
    const [formPreset, setFormPreset] = useState<
        TPersonalityPresetData | 'new' | null
    >(null);
    const [deleting, setDeleting] = useState<TPersonalityPresetData | null>(
        null,
    );

    return (
        <>
            <Head title="Agent presets" />

            <SettingsPageHeader
                title="Agent presets"
                description="Ready-made instructions for how an agent talks and behaves. Anyone here can start an agent from one, then change it."
                action={
                    <Button
                        className="min-h-11 sm:min-h-9"
                        onClick={() => setFormPreset('new')}
                    >
                        Add preset
                    </Button>
                }
            />

            <SettingsCard title="This workspace's presets">
                <div className="px-5 pb-5">
                    {presets.length === 0 ? (
                        <p className="rounded-lg border border-dashed p-6 text-sm text-muted-foreground">
                            No presets of your own yet. Everyone can still use
                            kviqi's below.
                        </p>
                    ) : (
                        <PresetList
                            presets={presets}
                            onEdit={setFormPreset}
                            onDelete={setDeleting}
                        />
                    )}
                </div>
            </SettingsCard>

            <SettingsCard title="kviqi's presets">
                <div className="px-5 pb-5">
                    <PresetList presets={builtInPresets} />
                </div>
            </SettingsCard>

            <PresetFormDialog
                preset={formPreset === 'new' ? null : formPreset}
                open={formPreset !== null}
                onOpenChange={(open) => (open ? null : setFormPreset(null))}
            />
            <DeletePresetDialog
                preset={deleting}
                onOpenChange={(open) => (open ? null : setDeleting(null))}
            />
        </>
    );
}

interface IPresetListProps {
    presets: TPersonalityPresetData[];
    onEdit?(preset: TPersonalityPresetData): void;
    onDelete?(preset: TPersonalityPresetData): void;
}

function PresetList({ presets, onEdit, onDelete }: IPresetListProps) {
    return (
        <ul className="divide-y divide-border rounded-lg border">
            {presets.map((preset) => (
                <li
                    key={preset.public_id ?? preset.name}
                    className="flex items-start gap-3 px-4 py-3"
                >
                    <div className="min-w-0 flex-1">
                        <p className="text-sm font-medium">{preset.name}</p>
                        <p className="mt-0.5 line-clamp-2 text-[13px] text-muted-foreground">
                            {preset.instructions}
                        </p>
                    </div>
                    {onEdit && onDelete ? (
                        <div className="flex shrink-0 gap-1">
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() => onEdit(preset)}
                            >
                                Edit
                                <span className="sr-only"> {preset.name}</span>
                            </Button>
                            <Button
                                variant="ghost"
                                size="sm"
                                className="text-destructive"
                                onClick={() => onDelete(preset)}
                            >
                                Delete
                                <span className="sr-only"> {preset.name}</span>
                            </Button>
                        </div>
                    ) : null}
                </li>
            ))}
        </ul>
    );
}

AgentPresets.layout = {
    breadcrumbs: [
        { title: 'Stack settings', href: editAiSettings() },
        { title: 'Agent presets', href: presetsIndex() },
    ],
};
