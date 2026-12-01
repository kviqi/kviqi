<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a routine's answer goes: the owner's inbox (their direct conversation with the agent),
 * a chat or channel the owner is in, a task's comments, or email addresses (the answer is also
 * in the owner's inbox).
 */
#[TypeScript]
enum RoutineDeliveryKind: string
{
    case Inbox = 'inbox';
    case Channel = 'channel';
    case Task = 'task';
    case Email = 'email';

    /**
     * Whether its runs answer in the owner's conversation with the agent: the inbox, and email,
     * whose answer is also kept there.
     */
    public function answersInInbox(): bool
    {
        return $this === self::Inbox || $this === self::Email;
    }
}
