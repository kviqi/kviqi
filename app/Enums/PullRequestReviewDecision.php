<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum PullRequestReviewDecision: string
{
    case Approved = 'approved';
    case ChangesRequested = 'changes_requested';
    case ReviewRequired = 'review_required';
    case None = 'none';
}
