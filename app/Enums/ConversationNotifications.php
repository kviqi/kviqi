<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which new messages in a conversation pop up for a person: all of them, only the ones that
 * tag them with `@`, or none. Each person sets it for themselves.
 */
#[TypeScript]
enum ConversationNotifications: string
{
    case All = 'all';
    case Mentions = 'mentions';
    case Muted = 'muted';
}
