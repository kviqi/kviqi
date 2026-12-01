<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum ReactionEmoji: string
{
    case ThumbsUp = 'thumbs_up';
    case Heart = 'heart';
    case Laugh = 'laugh';
}
