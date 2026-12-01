import { REACTION_OPTIONS } from '@/lib/reactions';
import type { TReactionEmoji } from '@/lib/reactions';
import { cn } from '@/lib/utils';

export interface IReactionsProps {
    /** A comment's or a project note's reactions. */
    reactions: App.Actions.Shared.Data.ReactionSummaryData[];
    disabled?: boolean;
    onToggle(emoji: TReactionEmoji): void;
}

/**
 * The reactions a comment or note has, as pills of the emoji and how many.
 * Yours is tinted, and a click adds or removes yours. Nothing shows without
 * reactions; new ones come from the comment's toolbar or the note's picker.
 */
export function Reactions({
    reactions,
    disabled = false,
    onToggle,
}: IReactionsProps) {
    const reacted = REACTION_OPTIONS.flatMap((option) => {
        const summary = reactions.find(
            (reaction) => reaction.emoji === option.emoji,
        );

        return summary && summary.count > 0 ? [{ option, summary }] : [];
    });

    if (reacted.length === 0) {
        return null;
    }

    return (
        <div className="flex flex-wrap gap-1.5 pt-1.5">
            {reacted.map(({ option, summary }) => (
                <button
                    key={option.emoji}
                    type="button"
                    disabled={disabled}
                    aria-pressed={summary.reacted_by_me}
                    aria-label={`${option.label}, ${summary.count}${summary.reacted_by_me ? ', including you' : ''}`}
                    onClick={() => onToggle(option.emoji)}
                    className={cn(
                        'flex h-6 items-center gap-1 rounded-full border px-2 text-[12.5px] font-semibold tabular-nums transition-colors focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none disabled:opacity-60 pointer-coarse:h-9 pointer-coarse:px-3',
                        summary.reacted_by_me
                            ? 'border-primary/30 bg-primary/10 text-primary'
                            : 'border-border bg-muted text-muted-foreground hover:text-foreground',
                    )}
                >
                    <span aria-hidden className="text-sm leading-none">
                        {option.glyph}
                    </span>
                    {summary.count}
                </button>
            ))}
        </div>
    );
}
