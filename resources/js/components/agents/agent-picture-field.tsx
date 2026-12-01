import { ImagePlus } from 'lucide-react';
import { useId, useState } from 'react';
import { AgentEmojiPicker } from '@/components/agents/agent-emoji-picker';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { IEmojiOption } from '@/lib/emoji-catalog';

export interface IAgentPictureFieldProps {
    value: string | null;
    onChange(emoji: string | null): void;
    /** Names the emoji grid; "Agent picture" by default. */
    pickerLabel?: string;
    /** The emoji to pick from; an agent's by default. */
    options?: IEmojiOption[];
}

/**
 * An agent's (or a tool's) picture as a small tile beside its name. It opens the emoji
 * grid; the pick shows in the tile and is saved with the form.
 */
export function AgentPictureField({
    value,
    onChange,
    pickerLabel = 'Agent picture',
    options,
}: IAgentPictureFieldProps) {
    const [isOpen, setIsOpen] = useState(false);
    const id = useId();

    return (
        <div className="grid gap-1.5">
            <span
                id={`${id}-label`}
                className="text-[13px] leading-none font-semibold"
            >
                Picture
            </span>
            <DropdownMenu open={isOpen} onOpenChange={setIsOpen}>
                <DropdownMenuTrigger asChild>
                    <button
                        type="button"
                        aria-labelledby={`${id}-label`}
                        aria-describedby={`${id}-value`}
                        className="flex size-11 items-center justify-center rounded-[9px] border bg-muted text-xl leading-none text-muted-foreground transition-colors outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 sm:size-[38px]"
                    >
                        {value ? (
                            <span aria-hidden>{value}</span>
                        ) : (
                            <ImagePlus className="size-[18px]" aria-hidden />
                        )}
                        <span id={`${id}-value`} className="sr-only">
                            {value ? `Picked ${value}` : 'No picture'}
                        </span>
                    </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start" className="w-80 p-2">
                    <DropdownMenuLabel className="px-1">
                        Picture
                    </DropdownMenuLabel>
                    <AgentEmojiPicker
                        value={value}
                        onChange={(emoji) => {
                            onChange(emoji);
                            setIsOpen(false);
                        }}
                        label={pickerLabel}
                        options={options}
                    />
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    );
}
