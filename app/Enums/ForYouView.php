<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which list of the For you page is open: the inbox of tasks that changed, what the person asked to
 * be reminded of later, their own todos, or what they are done with.
 */
#[TypeScript]
enum ForYouView: string
{
    case Inbox = 'inbox';
    case Later = 'later';
    case Todos = 'todos';
    case Done = 'done';

    /** Whether the view lists tasks that changed, one row each. */
    public function showsGroups(): bool
    {
        return $this !== self::Todos;
    }
}
