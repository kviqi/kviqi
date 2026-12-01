import { useMessageActionsContext } from '@/components/inbox/message-actions/message-actions-context';
import { useMessageListContext } from '@/components/inbox/message-actions/message-list-context';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { emojiLabel } from '@/lib/emoji-catalog';
import { reactionSummary } from '@/lib/message-reactions';
import type { TReactionData } from '@/lib/message-reactions';
import { cn } from '@/lib/utils';

export interface IReactionPillProps {
    reaction: TReactionData;
}

/**
 * One emoji's reactions under a message: the emoji and how many. Yours is
 * tinted, its tooltip names who reacted, and a click adds or removes yours.
 */
export function ReactionPill({ reaction }: IReactionPillProps) {
    const { react } = useMessageActionsContext();
    const { viewerName } = useMessageListContext();
    const summary = reactionSummary(reaction, viewerName);
    const label = emojiLabel(reaction.emoji);

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <button
                    type="button"
                    aria-pressed={reaction.reacted_by_viewer}
                    aria-label={`${label}, ${reaction.count} ${reaction.count === 1 ? 'reaction' : 'reactions'}. ${summary}`}
                    onClick={() => react(reaction.emoji)}
                    className={cn(
                        'flex h-7 items-center gap-1.5 rounded-full border px-2.5 text-[13px] font-semibold tabular-nums transition-colors focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                        reaction.reacted_by_viewer
                            ? 'border-primary/40 bg-primary/10 text-primary'
                            : 'border-border bg-muted text-muted-foreground hover:border-muted-foreground/40 hover:text-foreground',
                    )}
                >
                    <span aria-hidden className="text-base leading-none">
                        {reaction.emoji}
                    </span>
                    {reaction.count}
                </button>
            </TooltipTrigger>
            <TooltipContent className="flex items-center gap-2">
                <span aria-hidden className="text-lg leading-none">
                    {reaction.emoji}
                </span>
                {summary}
            </TooltipContent>
        </Tooltip>
    );
}
