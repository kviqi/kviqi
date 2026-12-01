<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum PullRequestState: string
{
    case Open = 'open';
    case Draft = 'draft';
    case Closed = 'closed';
    case Merged = 'merged';
}
