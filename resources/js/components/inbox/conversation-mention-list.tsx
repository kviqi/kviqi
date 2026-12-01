import { MentionListbox } from '@/components/mention-listbox';
import { UserAvatar } from '@/components/user-avatar';
import type { IUseMentionAtCursorReturn } from '@/hooks/use-mention-at-cursor';
import type { IConversationMentionCandidate } from '@/lib/conversation-mentions';
import { cn } from '@/lib/utils';

export interface IConversationMentionListProps {
    mention: IUseMentionAtCursorReturn<IConversationMentionCandidate>;
}

/**
 * Who matches the `@` being typed, above the reply box: agents (yours say
 * they will answer) and then people.
 */
export function ConversationMentionList({
    mention,
}: IConversationMentionListProps) {
    return (
        <MentionListbox
            mention={mention}
            groupLabel={(candidate) =>
                candidate.is_group
                    ? 'Groups'
                    : candidate.is_agent
                      ? 'Agents'
                      : 'People'
            }
            className="left-3 max-h-72 w-[min(340px,calc(100%-1.5rem))] rounded-[10px] p-1.5 sm:left-5"
            optionClassName="flex min-h-11 items-center gap-2.5 rounded-md px-2 py-1.5 hover:bg-muted aria-selected:bg-accent md:min-h-9"
            renderOption={(candidate, isActive) => (
                <>
                    {candidate.is_group ? (
                        <span
                            aria-hidden
                            className="flex size-[26px] shrink-0 items-center justify-center rounded-md bg-muted text-xs font-semibold text-muted-foreground"
                        >
                            @
                        </span>
                    ) : (
                        <UserAvatar
                            user={candidate}
                            variant="tile"
                            className="size-[26px] rounded-md text-xs"
                        />
                    )}
                    <span
                        className={cn(
                            'min-w-0 flex-1 truncate text-sm',
                            isActive && 'font-semibold',
                        )}
                    >
                        {candidate.name}
                    </span>
                    {candidate.note ? (
                        <span
                            className={cn(
                                'shrink-0 text-xs',
                                candidate.willAnswer
                                    ? 'font-medium text-primary'
                                    : 'text-muted-foreground',
                            )}
                        >
                            {candidate.note}
                        </span>
                    ) : null}
                </>
            )}
        />
    );
}
