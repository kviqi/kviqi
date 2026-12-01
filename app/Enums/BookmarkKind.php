<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a bookmark points at. The value is also the bookmark's morph type, so a bookmark row
 * names its target the same way the API does. A sprint series bookmark opens the series' latest
 * sprint, whichever that is when it is followed.
 */
#[TypeScript]
enum BookmarkKind: string
{
    case Container = 'container';
    case Conversation = 'conversation';
    case SprintSeries = 'sprint_series';
}
