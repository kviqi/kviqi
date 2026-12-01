<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum PullRequestChecksState: string
{
    case Success = 'success';
    case Failure = 'failure';
    case Pending = 'pending';
    case None = 'none';
}
