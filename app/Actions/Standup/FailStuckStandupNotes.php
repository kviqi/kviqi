<?php

namespace App\Actions\Standup;

use App\Enums\StandupNoteStatus;
use App\Jobs\GenerateStandupNoteJob;
use App\Models\StandupNote;
use App\Models\User;
use Illuminate\Bus\UniqueLock;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class FailStuckStandupNotes
{
    public const int QUEUED_GRACE_SECONDS = 15;

    public const int PROCESSING_GRACE_SECONDS = 150;

    /**
     * Mark standup notes failed when the AI queue never picks them up.
     */
    public function handle(User $user): void
    {
        if (! $user->hasStack()) {
            return;
        }

        $notes = StandupNote::query()
            ->where('user_id', $user->id)
            ->where('stack_id', $user->stack_id)
            ->whereIn('status', [StandupNoteStatus::Queued, StandupNoteStatus::Processing])
            ->get();

        foreach ($notes as $note) {
            if (! $this->isStuck($note)) {
                continue;
            }

            $this->fail($note);
        }
    }

    private function isStuck(StandupNote $note): bool
    {
        if ($note->status === StandupNoteStatus::Queued) {
            return $note->created_at->lte(now()->subSeconds(self::QUEUED_GRACE_SECONDS));
        }

        return $note->updated_at->lte(now()->subSeconds(self::PROCESSING_GRACE_SECONDS));
    }

    private function fail(StandupNote $note): void
    {
        $message = $note->status === StandupNoteStatus::Queued
            ? 'Standup never started. No queue worker is processing AI jobs.'
            : 'Standup generation timed out before it could finish.';

        $note->update([
            'status' => StandupNoteStatus::Failed,
            'error_message' => $message,
        ]);

        $this->forgetQueuedJob($note);
    }

    /**
     * Drop the waiting job and its uniqueness lock so another run can be queued.
     */
    private function forgetQueuedJob(StandupNote $note): void
    {
        $jobs = DB::table('jobs')->where('queue', 'ai')->get(['id', 'payload']);

        foreach ($jobs as $job) {
            $payload = json_decode((string) $job->payload, true);
            $command = is_array($payload) ? ($payload['data']['command'] ?? '') : '';

            if (! is_string($command) || ! $this->commandIsForNote($command, $note)) {
                continue;
            }

            DB::table('jobs')->where('id', $job->id)->delete();
        }

        (new UniqueLock(Cache::store()))->release(
            new GenerateStandupNoteJob($note->id, $note->user_id),
        );
    }

    private function commandIsForNote(string $command, StandupNote $note): bool
    {
        return str_contains($command, 'GenerateStandupNoteJob')
            && str_contains($command, 'standupNoteId";i:'.$note->id.';');
    }
}
