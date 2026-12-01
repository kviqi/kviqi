<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a message in a conversation is. A question asks the person for an answer.
 * An approval holds a change an agent proposed, for the person to approve or deny.
 */
#[TypeScript]
enum ConversationMessageKind: string
{
    case Message = 'message';
    case Question = 'question';
    case Approval = 'approval';

    /**
     * The kinds an agent can send with `send_message`. Approvals come only from the proposal tools.
     *
     * @return list<self>
     */
    public static function sendable(): array
    {
        return [self::Message, self::Question];
    }
}
