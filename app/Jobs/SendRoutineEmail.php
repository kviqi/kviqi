<?php

namespace App\Jobs;

use App\Actions\MailSettings\Helpers\BuildStackMailer;
use App\Actions\Routine\Helpers\RoutineMail;
use App\Enums\RoutineEmailSource;
use App\Enums\RoutineEmailStatus;
use App\Mail\RoutineEmail;
use App\Models\AiRoutineEmail;
use App\Models\AiRun;
use App\Models\StackMailSetting;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends one queued routine email and records how it went. Uses the stack's own SMTP or Resend
 * settings when configured, falling back to the server's shared mailer otherwise. It claims the
 * email first (`queued` to `sending`), so two jobs never send it twice; then it is `sent`.
 * Sending that throws puts it back to `queued` for the retry, and it is `failed` with the reason
 * when there is no mailer, the shared daily limit is reached, or its tries run out.
 */
#[Tries(3)]
#[Backoff([30, 120])]
class SendRoutineEmail implements ShouldQueue
{
    use Queueable;

    /**
     * How long the pause link in an email to the owner works.
     */
    public const int PAUSE_LINK_DAYS = 30;

    public function __construct(
        public readonly int $emailId,
    ) {
        $this->onQueue('ai');
    }

    public function handle(RoutineMail $routineMail, BuildStackMailer $buildStackMailer): void
    {
        $stackId = AiRoutineEmail::query()->withoutGlobalScope('stack')->whereKey($this->emailId)->value('stack_id');

        if ($stackId === null) {
            return;
        }

        $stackId = (int) $stackId;
        $stackSetting = $routineMail->stackSetting($stackId);

        if ($stackSetting === null && ! $routineMail->isServerMailerAvailable()) {
            $this->markFailed('This kviqi server has no mailer set up, so the email wasn\'t sent.', [RoutineEmailStatus::Queued]);

            return;
        }

        if ($stackSetting === null && $routineMail->hasReachedSharedLimit($stackId)) {
            $limit = $routineMail->sharedDailyLimit();
            $this->markFailed(
                "This workspace reached today's shared email limit ({$limit}/day). Add your own SMTP or Resend settings in Stack settings → Mail for unlimited routine emails.",
                [RoutineEmailStatus::Queued],
            );

            return;
        }

        $claimed = AiRoutineEmail::query()
            ->withoutGlobalScope('stack')
            ->whereKey($this->emailId)
            ->where('status', RoutineEmailStatus::Queued)
            ->update(['status' => RoutineEmailStatus::Sending]);

        if ($claimed === 0) {
            return;
        }

        $email = AiRoutineEmail::query()->withoutGlobalScope('stack')->with(['routine.owner', 'routine.agent'])->findOrFail($this->emailId);
        $routine = $email->routine;
        $owner = $routine->owner;

        if ($owner === null) {
            $this->markFailed('The routine\'s owner is gone.', [RoutineEmailStatus::Sending]);

            return;
        }

        $toOwnerOnly = array_map('mb_strtolower', $email->to) === [mb_strtolower($owner->email)];
        $fromAddress = $stackSetting?->from_address;
        $fromName = $stackSetting !== null
            ? (filled($stackSetting->from_name) ? (string) $stackSetting->from_name : (string) config('mail.from.name'))
            : null;
        $mailable = new RoutineEmail(
            subjectLine: $email->subject,
            body: $email->body ?? $this->answer($email),
            agentName: $routine->agent->name,
            ownerName: $owner->name,
            ownerEmail: $owner->email,
            routineName: $routine->name,
            pauseUrl: $toOwnerOnly ? URL::temporarySignedRoute('routines.email-pause', now()->addDays(self::PAUSE_LINK_DAYS), ['routine' => $routine->public_id]) : null,
            fromAddress: $fromAddress,
            fromName: $fromName,
        );

        try {
            if ($stackSetting !== null) {
                $buildStackMailer->send($stackSetting, $email->to, $mailable);
            } else {
                Mail::to($email->to)->send($mailable);
            }
        } catch (Throwable $exception) {
            $email->update(['status' => RoutineEmailStatus::Queued]);

            throw $exception;
        }

        $email->update([
            'status' => RoutineEmailStatus::Sent,
            'used_shared_sender' => $stackSetting === null,
            'sent_at' => now(),
            'error' => null,
        ]);
    }

    public function failed(Throwable $exception): void
    {
        $stackId = AiRoutineEmail::query()->withoutGlobalScope('stack')->whereKey($this->emailId)->value('stack_id');
        $secret = $stackId !== null
            ? StackMailSetting::query()->where('stack_id', (int) $stackId)->first()?->secret
            : null;
        $message = BuildStackMailer::redactSecret($exception->getMessage(), $secret);

        $this->markFailed(Str::limit($message, 250), [RoutineEmailStatus::Queued, RoutineEmailStatus::Sending]);
    }

    /**
     * A delivery's body: the answer of the run it delivers.
     */
    private function answer(AiRoutineEmail $email): string
    {
        $summary = $email->source === RoutineEmailSource::Delivery
            ? AiRun::query()->withoutGlobalScope('stack')->whereKey($email->run_id)->value('summary')
            : null;

        return filled($summary) ? (string) $summary : 'I finished, but I have nothing to add.';
    }

    /**
     * @param  list<RoutineEmailStatus>  $from
     */
    private function markFailed(string $error, array $from): void
    {
        AiRoutineEmail::query()
            ->withoutGlobalScope('stack')
            ->whereKey($this->emailId)
            ->whereIn('status', $from)
            ->update(['status' => RoutineEmailStatus::Failed, 'error' => $error]);
    }
}
