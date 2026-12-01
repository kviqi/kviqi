<?php

namespace App\Actions\Routine\Data;

use App\Enums\RoutineEmailSource;
use App\Enums\RoutineEmailState;
use App\Models\AiApproval;
use App\Models\AiRoutineEmail;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An email in a run's history: one it sent, or one it proposed that waits for approval or was
 * denied (from its `send_email` approval). `public_id` is the email's, or the approval's for one
 * not sent. The body (Markdown) and error show to the routine's owner only; a delivery's body
 * is the run's answer.
 */
#[TypeScript]
class RoutineEmailData extends Data
{
    /**
     * @param  list<string>  $to
     */
    public function __construct(
        public readonly string $public_id,
        public readonly RoutineEmailSource $source,
        public readonly array $to,
        public readonly string $subject,
        public readonly RoutineEmailState $status,
        public readonly ?string $body,
        public readonly ?string $error,
        public readonly ?string $sent_at,
        public readonly string $created_at,
    ) {}

    /**
     * @param  string|null  $answer  the run's answer, a delivery's body
     */
    public static function fromEmail(AiRoutineEmail $email, bool $isOwner, ?string $answer = null): self
    {
        return new self(
            public_id: $email->public_id,
            source: $email->source,
            to: $email->to,
            subject: $email->subject,
            status: RoutineEmailState::fromStatus($email->status),
            body: $isOwner ? ($email->body ?? $answer) : null,
            error: $isOwner ? $email->error : null,
            sent_at: $email->sent_at?->toIso8601String(),
            created_at: $email->created_at->toIso8601String(),
        );
    }

    /**
     * A `send_email` approval that sent nothing: pending, denied, expired or failed.
     */
    public static function fromApproval(AiApproval $approval, bool $isOwner): self
    {
        $action = $approval->action;

        return new self(
            public_id: $approval->public_id,
            source: RoutineEmailSource::SendEmail,
            to: array_values(array_map('strval', (array) ($action['to'] ?? []))),
            subject: (string) ($action['subject'] ?? ''),
            status: RoutineEmailState::fromApproval($approval->status, $approval->hasLapsed()),
            body: $isOwner ? (string) ($action['body'] ?? '') : null,
            error: $isOwner ? $approval->result_message : null,
            sent_at: null,
            created_at: $approval->created_at->toIso8601String(),
        );
    }
}
