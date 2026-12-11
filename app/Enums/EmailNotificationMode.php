<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How opted-in email notifications are delivered: batched after a short delay (skipping anything
 * seen in the app) or bundled into one daily digest email.
 */
#[TypeScript]
enum EmailNotificationMode: string
{
    case Batched = 'batched';
    case DailyDigest = 'daily_digest';
}
