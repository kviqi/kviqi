<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An email in a routine's history as people see it: from the email itself once it is sent
 * (queued, sending, sent or failed), or from the approval it waits for (`awaiting_approval`
 * while pending, `denied` when denied, expired or gone, `failed` when approving failed).
 */
#[TypeScript]
enum RoutineEmailState: string
{
    case AwaitingApproval = 'awaiting_approval';
    case Queued = 'queued';
    case Sending = 'sending';
    case Sent = 'sent';
    case Failed = 'failed';
    case Denied = 'denied';

    public static function fromStatus(RoutineEmailStatus $status): self
    {
        return self::from($status->value);
    }

    public static function fromApproval(AgentApprovalStatus $status, bool $hasLapsed): self
    {
        return match (true) {
            $status === AgentApprovalStatus::Pending && ! $hasLapsed => self::AwaitingApproval,
            $status === AgentApprovalStatus::Failed => self::Failed,
            default => self::Denied,
        };
    }
}
