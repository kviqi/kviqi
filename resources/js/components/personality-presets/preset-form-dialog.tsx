import { Form } from '@inertiajs/react';
import { toast } from 'sonner';
import { DialogFormField } from '@/components/dialog-form-field';
import { DialogFormFooter } from '@/components/dialog-form-footer';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import {
    store as storePreset,
    update as updatePreset,
} from '@/routes/personality-presets';

type TPersonalityPresetData =
    App.Actions.PersonalityPreset.Data.PersonalityPresetData;

export interface IPresetFormDialogProps {
    preset: TPersonalityPresetData | null;
    open: boolean;
    onOpenChange(open: boolean): void;
}

/** Adds a preset to the workspace, or changes one of its presets. */
export function PresetFormDialog({
    preset,
    open,
    onOpenChange,
}: IPresetFormDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {preset ? `Edit ${preset.name}` : 'Add preset'}
                    </DialogTitle>
                    <DialogDescription>
                        It fills in an agent's instructions, which can then be
                        changed.
                    </DialogDescription>
                </DialogHeader>
                {open ? (
                    <Form
                        {...(preset?.public_id
                            ? updatePreset.form(preset.public_id)
                            : storePreset.form())}
                        disableWhileProcessing
                        options={{ preserveScroll: true }}
                        onSuccess={() => {
                            toast.success(
                                preset ? 'Preset saved' : 'Preset added',
                            );
                            onOpenChange(false);
                        }}
                        className="grid gap-3.5"
                    >
                        {({ processing, errors }) => (
                            <>
                                <DialogFormField
                                    label="Name"
                                    htmlFor="preset-name"
                                    error={errors.name}
                                >
                                    <Input
                                        id="preset-name"
                                        name="name"
                                        defaultValue={preset?.name ?? ''}
                                        maxLength={60}
                                        required
                                        autoFocus
                                    />
                                </DialogFormField>
                                <DialogFormField
                                    label="Instructions"
                                    htmlFor="preset-instructions"
                                    error={errors.instructions}
                                >
                                    <Textarea
                                        id="preset-instructions"
                                        name="instructions"
                                        rows={6}
                                        defaultValue={
                                            preset?.instructions ?? ''
                                        }
                                        required
                                        className="resize-none rounded-lg leading-normal"
                                    />
                                </DialogFormField>
                                <DialogFormFooter
                                    submitLabel={
                                        preset ? 'Save preset' : 'Add preset'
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
