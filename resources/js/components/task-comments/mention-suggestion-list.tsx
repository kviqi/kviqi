import { AgentIcon } from '@/components/agents/agent-icon';
import type { TTaskAssigneeData } from '@/components/containers/types';
import { MentionListbox } from '@/components/mention-listbox';
import type { IUseMentionAtCursorReturn } from '@/hooks/use-mention-at-cursor';
import { isGroupMention, TASK_GROUP_MENTIONS } from '@/lib/group-mentions';

const groupDescriptions = new Map(
    TASK_GROUP_MENTIONS.map((group) => [group.email, group.description]),
);

export interface IMentionSuggestionListProps {
    mention: IUseMentionAtCursorReturn<TTaskAssigneeData>;
}

/**
 * The people and agents matching the @ before the cursor. It opens above the
 * composer, or below it when the conversation's scroll area has no room above,
 * as when editing the first comment.
 */
export function MentionSuggestionList({
    mention,
}: IMentionSuggestionListProps) {
    return (
        <MentionListbox
            mention={mention}
            className="left-0 max-h-48 w-full rounded-lg p-1"
            optionClassName="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left text-sm hover:bg-accent aria-selected:bg-accent pointer-coarse:min-h-11"
            renderOption={(member) => (
                <>
                    {member.is_agent ? (
                        <AgentIcon
                            name={member.name}
                            emoji={member.avatar_emoji}
                            className="h-5 w-5 shrink-0"
                        />
                    ) : isGroupMention(member) ? (
                        <span
                            aria-hidden
                            className="flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-muted text-xs font-semibold text-muted-foreground"
                        >
                            @
                        </span>
                    ) : null}
                    <span className="font-medium">{member.name}</span>
                    <span className="truncate text-muted-foreground">
                        {groupDescriptions.get(member.email) ??
                            (member.is_agent ? 'Agent' : member.email)}
                    </span>
                </>
            )}
        />
    );
}
