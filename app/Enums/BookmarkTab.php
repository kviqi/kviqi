<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The tab of a project a bookmark opens. A bookmark without a tab opens the container's own page,
 * which is a project's overview, so the overview has no case here.
 */
#[TypeScript]
enum BookmarkTab: string
{
    case Tasks = 'tasks';
    case Notes = 'notes';
    case Chat = 'chat';
    case Ask = 'ask';
    case Files = 'files';
}
