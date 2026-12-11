<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The notification categories a person can opt into receiving by email.
 */
#[TypeScript]
enum EmailNotificationKind: string
{
    case Assigned = 'assigned';
    case Mentioned = 'mentioned';
    case Replied = 'replied';
    case AgentWaiting = 'agent_waiting';

    public static function fromActivityKind(ActivityKind $kind): ?self
    {
        return match ($kind) {
            ActivityKind::Assigned => self::Assigned,
            ActivityKind::Mentioned => self::Mentioned,
            ActivityKind::Replied => self::Replied,
            ActivityKind::AgentQuestion, ActivityKind::AgentPlan => self::AgentWaiting,
            default => null,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Assigned => 'Assigned',
            self::Mentioned => 'Mentioned',
            self::Replied => 'Reply',
            self::AgentWaiting => 'Agent waiting',
        };
    }
}
