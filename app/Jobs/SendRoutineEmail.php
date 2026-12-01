<?php

namespace App\Jobs;

use App\Actions\Routine\Helpers\RoutineMail;
use App\Enums\RoutineEmailSource;
use App\Enums\RoutineEmailStatus;
use App\Mail\RoutineEmail;
use App\Models\AiRoutineEmail;
use App\Models\AiRun;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends one queued routine email and records how it went. It claims the email first (`queued`
 * to `sending`), so two jobs never send it twice; then it is `sent`. Sending that throws puts it
 * back to `queued` for the retry, and it is `failed` with the reason when there is no mailer or
 * its tries run out.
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

    public function handle(RoutineMail $routineMail): void
    {
        if (! $routineMail->isAvailable()) {
            $this->markFailed('This kviqi server has no mailer set up, so the email wasn\'t sent.', [RoutineEmailStatus::Queued]);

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

        try {
            Mail::to($email->to)->send(new RoutineEmail(
                subjectLine: $email->subject,
                body: $email->body ?? $this->answer($email),
                agentName: $routine->agent->name,
                ownerName: $owner->name,
                ownerEmail: $owner->email,
                routineName: $routine->name,
                pauseUrl: $toOwnerOnly ? URL::temporarySignedRoute('routines.email-pause', now()->addDays(self::PAUSE_LINK_DAYS), ['routine' => $routine->public_id]) : null,
            ));
        } catch (Throwable $exception) {
            $email->update(['status' => RoutineEmailStatus::Queued]);

            throw $exception;
        }

        $email->update(['status' => RoutineEmailStatus::Sent, 'sent_at' => now(), 'error' => null]);
    }

    public function failed(Throwable $exception): void
    {
        $this->markFailed(Str::limit($exception->getMessage(), 250), [RoutineEmailStatus::Queued, RoutineEmailStatus::Sending]);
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
