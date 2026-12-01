<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum StatusType: string
{
    case Open = 'open';
    case Active = 'active';
    case Done = 'done';
    case Closed = 'closed';

    public function countsTowardWorkload(): bool
    {
        return ! in_array($this->value, self::excludedFromWorkload(), true);
    }

    /**
     * @return list<string>
     */
    public static function excludedFromWorkload(): array
    {
        return [self::Done->value, self::Closed->value];
    }
}
