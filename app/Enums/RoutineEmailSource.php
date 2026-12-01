<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Why a routine sent an email: its answer goes to email addresses, or its run wrote one with `send_email`.
 */
#[TypeScript]
enum RoutineEmailSource: string
{
    case Delivery = 'delivery';
    case SendEmail = 'send_email';
}
