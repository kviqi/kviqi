<?php

namespace App\Actions\Routine\Helpers;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Enums\RoutineEmailSource;
use App\Enums\RoutineEmailStatus;
use App\Jobs\SendRoutineEmail;
use App\Models\AiRoutineEmail;
use App\Models\AiRun;

/**
 * Keeps an email a routine's run sends, and queues it on the `ai` queue once the transaction it
 * is made in commits. Only emails that go out are kept here: one waiting for approval is the
 * run's `send_email` approval until it is approved.
 */
class RecordRoutineEmail
{
    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * @param  AiRun  $run  a routine's run
     * @param  list<string>  $to
     * @param  string|null  $body  Markdown; null for a delivery, whose body is the run's answer
     */
    public function handle(AiRun $run, RoutineEmailSource $source, array $to, string $subject, ?string $body, ?int $approvalId = null): AiRoutineEmail
    {
        $email = AiRoutineEmail::create([
            'public_id' => $this->generatePublicId->unique(length: 10, modelClass: AiRoutineEmail::class, withoutGlobalScope: 'stack'),
            'stack_id' => $run->stack_id,
            'routine_id' => $run->routine_id,
            'run_id' => $run->id,
            'approval_id' => $approvalId,
            'source' => $source,
            'to' => $to,
            'subject' => $subject,
            'body' => $body,
            'status' => RoutineEmailStatus::Queued,
        ]);

        SendRoutineEmail::dispatch($email->id)->afterCommit();

        return $email;
    }
}
