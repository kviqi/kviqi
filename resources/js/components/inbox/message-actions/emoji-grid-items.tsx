import {
    DropdownMenuItem,
    DropdownMenuLabel,
} from '@/components/ui/dropdown-menu';
import { EMOJI_CATEGORIES } from '@/lib/emoji-catalog';

export interface IEmojiGridItemsProps {
    onPick(emoji: string): void;
}

/**
 * Every emoji in the catalog, grouped by category, as menu items. Arrow keys
 * move through them, and typing a name ("thu…") jumps to it.
 */
export function EmojiGridItems({ onPick }: IEmojiGridItemsProps) {
    return (
        <div className="max-h-80 overflow-y-auto">
            {EMOJI_CATEGORIES.map((category) => (
                <div
                    key={category.name}
                    role="group"
                    aria-label={category.name}
                >
                    <DropdownMenuLabel className="px-1.5 pt-2 pb-1 text-xs font-semibold text-muted-foreground">
                        {category.name}
                    </DropdownMenuLabel>
                    <div className="grid grid-cols-8 gap-0.5">
                        {category.emoji.map(({ emoji, label }) => (
                            <DropdownMenuItem
                                key={emoji}
                                textValue={label}
                                aria-label={label}
                                title={label}
                                onSelect={() => onPick(emoji)}
                                className="flex size-9 items-center justify-center rounded-md p-0 text-xl leading-none transition-transform focus:scale-110"
                            >
                                <span aria-hidden>{emoji}</span>
                            </DropdownMenuItem>
                        ))}
                    </div>
                </div>
            ))}
        </div>
    );
}
