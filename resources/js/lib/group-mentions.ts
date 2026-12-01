/**
 * A tag that reaches a group, like `@everyone`. It sits in the `@` lists
 * beside people, under an email that no person has, so it is never sent as
 * a person's mention.
 */
export interface IGroupMention {
    name: string;
    email: string;
    /** Who it tags, shown beside it in the list. */
    description: string;
}

const GROUP_EMAIL_PREFIX = 'group:';

function groupMention(name: string, description: string): IGroupMention {
    return { name, email: `${GROUP_EMAIL_PREFIX}${name}`, description };
}

/** Whether a candidate in an `@` list is a group tag, not a person. */
export function isGroupMention(candidate: { email: string }): boolean {
    return candidate.email.startsWith(GROUP_EMAIL_PREFIX);
}

/** The group tags of a task comment. */
export const TASK_GROUP_MENTIONS: IGroupMention[] = [
    groupMention('everyone', 'Everyone in this list or project'),
    groupMention('assignees', 'The people assigned'),
    groupMention('watchers', 'The stakeholders'),
];

/** The group tags of a chat, and of a channel, which adds `@channel`. */
export function conversationGroupMentions(isChannel: boolean): IGroupMention[] {
    return [
        groupMention(
            'everyone',
            isChannel ? 'Everyone in this channel' : 'Everyone in this chat',
        ),
        ...(isChannel
            ? [groupMention('channel', 'Everyone in this channel')]
            : []),
    ];
}
