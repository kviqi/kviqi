import { Button } from '@/components/ui/button';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { AGENT_EMOJI_OPTIONS } from '@/lib/agent-emoji';
import type { IEmojiOption } from '@/lib/emoji-catalog';

export interface IAgentEmojiPickerProps {
    value: string | null;
    onChange(emoji: string | null): void;
    disabled?: boolean;
    /** Names the group, for example "Picture for Scout". */
    label: string;
    /** The emoji to pick from; an agent's by default. */
    options?: IEmojiOption[];
}

/**
 * A fixed grid of emoji to pick an agent's (or a tool's) picture from, plus a
 * way back to its initial.
 */
export function AgentEmojiPicker({
    value,
    onChange,
    disabled = false,
    label,
    options = AGENT_EMOJI_OPTIONS,
}: IAgentEmojiPickerProps) {
    return (
        <div className="space-y-2">
            <ToggleGroup
                type="single"
                aria-label={label}
                value={value ?? ''}
                onValueChange={(emoji) => {
                    if (emoji !== '') {
                        onChange(emoji);
                    }
                }}
                disabled={disabled}
                className="grid grid-cols-8 gap-1"
            >
                {options.map(({ emoji, label: emojiLabel }) => (
                    <ToggleGroupItem
                        key={emoji}
                        value={emoji}
                        aria-label={emojiLabel}
                        className="aspect-square rounded-md text-xl leading-none data-[state=on]:ring-2 data-[state=on]:ring-primary"
                    >
                        <span aria-hidden>{emoji}</span>
                    </ToggleGroupItem>
                ))}
            </ToggleGroup>
            <Button
                type="button"
                variant="ghost"
                size="sm"
                disabled={disabled || value === null}
                onClick={() => onChange(null)}
            >
                Remove picture
            </Button>
        </div>
    );
}
