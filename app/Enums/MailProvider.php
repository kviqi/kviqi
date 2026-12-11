<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum MailProvider: string
{
    case Smtp = 'smtp';
    case Resend = 'resend';

    public function label(): string
    {
        return match ($this) {
            self::Smtp => 'SMTP',
            self::Resend => 'Resend',
        };
    }
}
