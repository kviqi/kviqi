<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Who can find a channel. Anyone in the stack can browse and join a public channel; a private
 * one is invite only, like a chat.
 */
#[TypeScript]
enum ConversationVisibility: string
{
    case Public = 'public';
    case Private = 'private';
}
