<?php

namespace App\Actions\Routine\Helpers;

use App\Enums\RoutineEmailStatus;
use App\Models\AiRoutineEmail;
use App\Models\StackMailSetting;
use Illuminate\Validation\ValidationException;

/**
 * Whether routine emails can be sent for a stack, and whether a stack relying on the server's
 * shared mailer has reached its daily limit. Stacks with their own SMTP or Resend settings are
 * never limited by the shared sender cap.
 */
class RoutineMail
{
    /**
     * The server mailers that send nothing.
     *
     * @var list<string>
     */
    private const array NOT_SENDING = ['log', 'array'];

    /**
     * Whether the server's shared default mailer is configured to send real mail.
     */
    public function isServerMailerAvailable(): bool
    {
        return ! in_array((string) config('mail.default'), self::NOT_SENDING, true);
    }

    /**
     * The stack's own usable mail settings, or null when it falls back to the shared sender.
     */
    public function stackSetting(int $stackId): ?StackMailSetting
    {
        $setting = StackMailSetting::query()->where('stack_id', $stackId)->first();

        return $setting !== null && $setting->isUsable() ? $setting : null;
    }

    /**
     * Whether routines can send email — either through this stack's own mail settings or through
     * the server's shared mailer.
     */
    public function isAvailable(?int $stackId = null): bool
    {
        if ($stackId !== null && $this->stackSetting($stackId) !== null) {
            return true;
        }

        return $this->isServerMailerAvailable();
    }

    /**
     * @throws ValidationException with the plain reason, on the field that asked for email
     */
    public function ensureAvailable(string $field, ?int $stackId = null): void
    {
        if (! $this->isAvailable($stackId)) {
            throw ValidationException::withMessages([
                $field => ['This kviqi server has no mailer set up, so routines can\'t send email here.'],
            ]);
        }
    }

    /**
     * The daily per-stack cap for routine emails sent through the shared server mailer, or null
     * when no cap is configured.
     */
    public function sharedDailyLimit(): ?int
    {
        $limit = config('mail.shared_daily_limit');

        return is_numeric($limit) && (int) $limit > 0 ? (int) $limit : null;
    }

    /**
     * How many routine emails this stack has sent today (UTC) through the shared server mailer.
     */
    public function sharedSentToday(int $stackId): int
    {
        return AiRoutineEmail::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', $stackId)
            ->where('used_shared_sender', true)
            ->where('status', RoutineEmailStatus::Sent)
            ->where('sent_at', '>=', now()->startOfDay())
            ->count();
    }

    /**
     * Whether a stack using the shared server mailer has hit today's cap. Always false when the
     * stack sends through its own SMTP or Resend settings.
     */
    public function hasReachedSharedLimit(int $stackId): bool
    {
        if ($this->stackSetting($stackId) !== null) {
            return false;
        }

        $limit = $this->sharedDailyLimit();

        return $limit !== null && $this->sharedSentToday($stackId) >= $limit;
    }
}
