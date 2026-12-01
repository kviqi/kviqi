<?php

namespace App\Enums;

/**
 * A tag that reaches a group instead of one person, typed as `@everyone` and the like.
 *
 * In a chat or channel, `@everyone` tags everyone in it and `@channel` does the same, but only in
 * channels. On a task comment, `@everyone` tags the task's container members, `@assignees` its
 * assignees and `@watchers` its stakeholders, who follow the task.
 */
enum GroupMention: string
{
    case Everyone = 'everyone';
    case Assignees = 'assignees';
    case Watchers = 'watchers';
    case Channel = 'channel';
}
