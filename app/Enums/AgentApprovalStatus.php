<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where an approval stands. Only a pending approval can be decided, and only before it expires.
 * Approved means its action ran, failed means it was approved but could not run.
 */
#[TypeScript]
enum AgentApprovalStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Denied = 'denied';
    case Failed = 'failed';
    case Expired = 'expired';
}
