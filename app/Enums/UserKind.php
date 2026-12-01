<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A human is a person who signs in. An agent and an integration (a tool connected to a channel)
 * are users only so they can author messages: they never sign in, and an integration is never a
 * person, a participant, or an agent.
 */
#[TypeScript]
enum UserKind: string
{
    case Human = 'human';
    case Agent = 'agent';
    case Integration = 'integration';
}
