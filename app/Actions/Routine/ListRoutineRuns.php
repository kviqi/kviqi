<?php

namespace App\Actions\Routine;

use App\Actions\Routine\Data\RoutineEmailData;
use App\Actions\Routine\Data\RoutineRunData;
use App\Actions\Routine\Data\RoutineRunPageData;
use App\Enums\AgentApprovalKind;
use App\Enums\AgentApprovalStatus;
use App\Enums\AgentRunStatus;
use App\Enums\RoutineHistoryKind;
use App\Enums\RoutineMissReason;
use App\Models\AiApproval;
use App\Models\AiRoutine;
use App\Models\AiRoutineEmail;
use App\Models\AiRoutineMiss;
use App\Models\AiRun;
use App\Models\User;
use Illuminate\Support\Collection;

class ListRoutineRuns
{
    public const int PER_PAGE = 20;

    /**
     * A page of the routine's history, newest first: its runs, and the times it was skipped
     * because its agent's machine was off. A run's answer, error and where it answered show to the
     * owner only, since the run saw what they see; they are read for the page's runs only. Each
     * run lists the emails it sent or proposed, with their bodies for the owner only.
     *
     * `withPrivate` false leaves them out for the owner too, such as for an agent run whose
     * answer others may read.
     */
    public function handle(User $viewer, AiRoutine $routine, int $page = 1, int $perPage = self::PER_PAGE, bool $withPrivate = true): RoutineRunPageData
    {
        $page = max(1, $page);
        $window = $page * $perPage + 1;

        $runs = $routine->runs()
            ->withoutGlobalScope('stack')
            ->latest('id')
            ->limit($window)
            ->get(['id', 'created_at'])
            ->map(fn (AiRun $run): array => ['at' => $run->created_at->toIso8601String(), 'run_id' => (int) $run->id, 'miss_reason' => null]);

        $misses = AiRoutineMiss::query()
            ->withoutGlobalScope('stack')
            ->where('routine_id', $routine->id)
            ->latest('due_at')
            ->limit($window)
            ->get(['id', 'due_at', 'reason'])
            ->map(fn (AiRoutineMiss $miss): array => ['at' => $miss->due_at->toIso8601String(), 'run_id' => null, 'miss_reason' => $miss->reason]);

        /** @var Collection<int, array{at: string, run_id: int|null, miss_reason: RoutineMissReason|null}> $history */
        $history = $runs->concat($misses)->sortByDesc('at')->values();
        $entries = $history->slice(($page - 1) * $perPage, $perPage)->values();

        return new RoutineRunPageData(
            runs: $this->entries($entries, $withPrivate && (int) $routine->owner_user_id === (int) $viewer->id),
            page: $page,
            has_more: $history->count() > $page * $perPage,
        );
    }

    /**
     * @param  Collection<int, array{at: string, run_id: int|null, miss_reason: RoutineMissReason|null}>  $entries
     * @return list<RoutineRunData>
     */
    private function entries(Collection $entries, bool $isOwner): array
    {
        $runIds = $entries->pluck('run_id')->filter()->values();
        $columns = ['id', 'public_id', 'status', 'cost_usd', 'created_at', 'updated_at'];
        $unsentEmailApprovals = fn ($approvals) => $approvals
            ->where('kind', AgentApprovalKind::SendEmail)
            ->where('status', '!=', AgentApprovalStatus::Approved);

        $runs = $runIds->isEmpty() ? collect() : AiRun::query()
            ->withoutGlobalScope('stack')
            ->whereKey($runIds)
            ->with([
                'routineEmails' => fn ($emails) => $emails->withoutGlobalScope('stack')->latest('id')->limit(RoutineRunData::MAX_EMAILS),
                'approvals' => fn ($approvals) => $unsentEmailApprovals($approvals)->latest('id')->limit(RoutineRunData::MAX_EMAILS),
            ])
            ->withCount(['routineEmails' => fn ($emails) => $emails->withoutGlobalScope('stack'), 'approvals' => $unsentEmailApprovals])
            ->when($isOwner, fn ($query) => $query->with([
                'conversation' => fn ($conversation) => $conversation->withoutGlobalScope('stack')->select(['id', 'public_id']),
                'task:id,public_id',
            ]))
            ->get($isOwner ? [...$columns, 'summary', 'error_code', 'conversation_id', 'task_id'] : $columns)
            ->keyBy('id');

        return array_values($entries->map(function (array $entry) use ($runs, $isOwner): RoutineRunData {
            $run = $entry['run_id'] === null ? null : $runs->get($entry['run_id']);

            if ($run === null) {
                return new RoutineRunData(kind: RoutineHistoryKind::Missed, at: $entry['at'], miss_reason: $entry['miss_reason']);
            }

            return new RoutineRunData(
                kind: RoutineHistoryKind::Run,
                at: $entry['at'],
                run_public_id: $run->public_id,
                status: $run->status,
                finished_at: $run->status->isTerminal() ? $run->updated_at->toIso8601String() : null,
                answer: $isOwner && $run->status === AgentRunStatus::Succeeded ? $run->summary : null,
                error_code: $isOwner ? $run->error_code : null,
                cost_usd: $run->cost_usd,
                conversation_public_id: $isOwner ? $run->conversation?->public_id : null,
                task_public_id: $isOwner ? $run->task?->public_id : null,
                emails: $this->emails($run, $isOwner),
                email_count: (int) $run->routine_emails_count + (int) $run->approvals_count,
            );
        })->all());
    }

    /**
     * The run's latest emails, sent and not sent, oldest first.
     *
     * @return list<RoutineEmailData>
     */
    private function emails(AiRun $run, bool $isOwner): array
    {
        $answer = $isOwner ? $run->summary : null;

        return array_values($run->routineEmails
            ->map(fn (AiRoutineEmail $email): RoutineEmailData => RoutineEmailData::fromEmail($email, $isOwner, $answer))
            ->concat($run->approvals->map(fn (AiApproval $approval): RoutineEmailData => RoutineEmailData::fromApproval($approval, $isOwner)))
            ->sortByDesc('created_at')
            ->take(RoutineRunData::MAX_EMAILS)
            ->sortBy('created_at')
            ->values()
            ->all());
    }
}
