<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How risky Greptile judged a pull request's change in a completed review.
 */
#[TypeScript]
enum GreptileRiskLevel: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Critical = 'critical';

    /**
     * Map Greptile's own risk level, or null for one this version does not know.
     */
    public static function fromGreptile(mixed $riskLevel): ?self
    {
        return is_string($riskLevel) ? self::tryFrom(mb_strtolower($riskLevel)) : null;
    }
}
