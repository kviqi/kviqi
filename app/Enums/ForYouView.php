<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which slice of the For you page is open: everything, what waits on the person, a todos view, or
 * an updates view.
 */
#[TypeScript]
enum ForYouView: string
{
    case Everything = 'everything';
    case NeedsYou = 'needs_you';
    case Unread = 'unread';
    case Today = 'today';
    case Upcoming = 'upcoming';
    case NoDate = 'no_date';
    case Done = 'done';
    case People = 'people';
    case Agents = 'agents';
    case Cleared = 'cleared';

    /** Whether the view lists what waits on the person: agents' questions and plans. */
    public function showsNeeds(): bool
    {
        return in_array($this, [self::Everything, self::NeedsYou, self::Unread], true);
    }

    /** Whether the view lists updates: lines that are only to read. */
    public function showsUpdates(): bool
    {
        return in_array($this, [self::Everything, self::Unread, self::People, self::Agents, self::Cleared], true);
    }
}
