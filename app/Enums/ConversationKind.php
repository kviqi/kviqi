<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A direct conversation is the one per pair of users: where an agent reaches the person it works
 * for, or where two people message each other. A chat is an invite-only group with a title and
 * its own context, so a person can keep several with the same agent. A channel has a name, an
 * optional description, is public or private, and can have connected tools.
 */
#[TypeScript]
enum ConversationKind: string
{
    case Direct = 'direct';
    case Chat = 'chat';
    case Channel = 'channel';

    /**
     * A chat or a channel: people can be added to it, removed from it, and leave it.
     */
    public function isGroup(): bool
    {
        return $this !== self::Direct;
    }

    /**
     * The kinds that are groups.
     *
     * @return list<self>
     */
    public static function groups(): array
    {
        return array_values(array_filter(self::cases(), fn (self $kind): bool => $kind->isGroup()));
    }
}
