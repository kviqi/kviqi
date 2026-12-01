import { Hash, Lock } from 'lucide-react';
import { useId, useState } from 'react';
import { DialogFormField } from '@/components/dialog-form-field';
import InputError from '@/components/input-error';
import { SegmentedControl } from '@/components/segmented-control';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import {
    CHANNEL_DESCRIPTION_MAX_LENGTH,
    CHANNEL_NAME_MAX_LENGTH,
} from '@/lib/conversation-helpers';
import type { TConversationVisibility } from '@/lib/conversation-helpers';

/** Public or Private, each with its icon and what it means. */
export const CHANNEL_VISIBILITY_OPTIONS = [
    {
        value: 'public' as const,
        label: 'Public',
        icon: Hash,
        hint: 'Anyone in your stack can find and join it.',
    },
    {
        value: 'private' as const,
        label: 'Private',
        icon: Lock,
        hint: 'Only people who are added can see it.',
    },
];

export interface IChannelFormFieldsProps {
    defaults?: {
        name: string;
        description: string | null;
        visibility: TConversationVisibility;
    };
    errors: Partial<Record<'name' | 'description' | 'visibility', string>>;
}

/**
 * A channel's name (after a `#`), its optional description, and who can
 * join it, for the New channel and Edit channel forms.
 */
export function ChannelFormFields({
    defaults,
    errors,
}: IChannelFormFieldsProps) {
    const id = useId();
    const [visibility, setVisibility] = useState<TConversationVisibility>(
        defaults?.visibility ?? 'public',
    );
    const visibilityHint = CHANNEL_VISIBILITY_OPTIONS.find(
        (option) => option.value === visibility,
    )?.hint;

    return (
        <>
            <DialogFormField
                label="Name"
                htmlFor={`${id}-name`}
                error={errors.name}
            >
                <div className="relative">
                    <span
                        aria-hidden
                        className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted-foreground"
                    >
                        #
                    </span>
                    <Input
                        id={`${id}-name`}
                        name="name"
                        defaultValue={defaults?.name}
                        required
                        autoFocus
                        maxLength={CHANNEL_NAME_MAX_LENGTH + 1}
                        placeholder="errors"
                        autoComplete="off"
                        aria-invalid={errors.name ? true : undefined}
                        className="pl-7"
                    />
                </div>
            </DialogFormField>
            <DialogFormField
                label="Description"
                hint="Optional"
                htmlFor={`${id}-description`}
                error={errors.description}
            >
                <Textarea
                    id={`${id}-description`}
                    name="description"
                    rows={2}
                    defaultValue={defaults?.description ?? ''}
                    maxLength={CHANNEL_DESCRIPTION_MAX_LENGTH}
                    placeholder="What it's for"
                    className="resize-none rounded-lg"
                />
            </DialogFormField>
            <div className="grid gap-1.5">
                <span
                    id={`${id}-visibility`}
                    className="text-[13px] leading-none font-semibold"
                >
                    Who can join
                </span>
                <input type="hidden" name="visibility" value={visibility} />
                <SegmentedControl<TConversationVisibility>
                    value={visibility}
                    options={CHANNEL_VISIBILITY_OPTIONS}
                    onChange={setVisibility}
                    aria-labelledby={`${id}-visibility`}
                />
                <span className="text-[12.5px] text-muted-foreground">
                    {visibilityHint}
                </span>
                <InputError message={errors.visibility} />
            </div>
        </>
    );
}
