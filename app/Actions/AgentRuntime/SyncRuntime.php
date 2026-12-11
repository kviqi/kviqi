<?php

namespace App\Actions\AgentRuntime;

use App\Actions\AgentFollowUp\StartDueAgentFollowUps;
use App\Actions\AgentGateway\IssueRunToken;
use App\Actions\AgentRun\Helpers\BroadcastAgentRunChange;
use App\Actions\AgentRun\Helpers\GenerateAgentRunAttemptPublicId;
use App\Actions\AgentRun\Helpers\MoveAgentRunTask;
use App\Actions\AgentRun\Helpers\ReadReviewVerdict;
use App\Actions\AgentRun\PostAgentRunResult;
use App\Actions\AgentRuntime\Data\RunManifestData;
use App\Actions\AgentRuntime\Data\RuntimeAttemptAckData;
use App\Actions\AgentRuntime\Data\RuntimeAttemptReportData;
use App\Actions\AgentRuntime\Data\RuntimeEventData;
use App\Actions\AgentRuntime\Data\RuntimeSyncData;
use App\Actions\AgentRuntime\Data\RuntimeSyncResultData;
use App\Actions\AgentRuntime\Helpers\IssueRunGitHubLogin;
use App\Actions\AgentRuntime\Helpers\RunSkills;
use App\Actions\AgentRuntime\Helpers\RuntimeAttention;
use App\Actions\GitHub\Helpers\GitHubAppUnavailable;
use App\Actions\PullRequest\AttachAgentPullRequest;
use App\Actions\Routine\DeliverRoutineAnswer;
use App\Actions\Routine\RecordRoutineRunResult;
use App\Actions\Routine\StartDueRoutines;
use App\Enums\AgentKind;
use App\Enums\AgentRunPurpose;
use App\Enums\AgentRunStatus;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\AiRunEvent;
use App\Models\AiRuntime;
use Closure;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class SyncRuntime
{
    public const int PROTOCOL_VERSION = 1;

    /** While someone the runtime works for is using kviqi, so an agent they ask starts within seconds. */
    private const int POLL_IN_USE_SECONDS = 3;

    /** While the runtime has work. */
    private const int POLL_BUSY_SECONDS = 5;

    private const int POLL_IDLE_SECONDS = 30;

    public const int MAX_PAYLOAD_BYTES = 65536;

    public const int MAX_EVENTS_PER_REPORT = 200;

    private const int MAX_COST_USD = 999999;

    public function __construct(
        private readonly GenerateAgentRunAttemptPublicId $generateAgentRunAttemptPublicId,
        private readonly BroadcastAgentRunChange $broadcastAgentRunChange,
        private readonly PostAgentRunResult $postAgentRunResult,
        private readonly IssueRunToken $issueRunToken,
        private readonly StartDueAgentFollowUps $startDueAgentFollowUps,
        private readonly StartDueRoutines $startDueRoutines,
        private readonly RecordRoutineRunResult $recordRoutineRunResult,
        private readonly DeliverRoutineAnswer $deliverRoutineAnswer,
        private readonly AttachAgentPullRequest $attachAgentPullRequest,
        private readonly MoveAgentRunTask $moveAgentRunTask,
        private readonly ReadReviewVerdict $readReviewVerdict,
        private readonly RunSkills $runSkills,
        private readonly RuntimeAttention $runtimeAttention,
        private readonly IssueRunGitHubLogin $issueRunGitHubLogin,
    ) {}

    /**
     * Take a daemon's reports, tell it which attempts to stop, and hand it new work.
     *
     * @throws ValidationException when the daemon speaks another protocol version
     */
    public function handle(AiRuntime $runtime, RuntimeSyncData $data): RuntimeSyncResultData
    {
        if ($data->protocol !== self::PROTOCOL_VERSION) {
            throw ValidationException::withMessages([
                'protocol' => ['This server uses protocol version '.self::PROTOCOL_VERSION.'. Upgrade whichever side is older.'],
            ]);
        }

        $runtime->update([
            'protocol_version' => $data->protocol,
            'daemon_version' => $data->daemon_version,
            'capabilities' => $data->capabilities,
            'last_seen_at' => now(),
        ]);

        if ($data->fresh_start) {
            $this->failForgottenAttempts($runtime, $data);
        }

        $acks = collect($data->attempts)
            ->map(fn (RuntimeAttemptReportData $report): RuntimeAttemptAckData => $this->applyReport($runtime, $report))
            ->all();

        $liveAttempts = AiRunAttempt::query()
            ->where('runtime_id', $runtime->id)
            ->whereNull('finished_at')
            ->count();

        $claims = $this->claimRuns($runtime, max(0, $data->capacity - $liveAttempts))->all();

        return new RuntimeSyncResultData(
            attempts: $acks,
            claims: $claims,
            poll_after_seconds: match (true) {
                $this->runtimeAttention->isAttentive($runtime) => self::POLL_IN_USE_SECONDS,
                $claims !== [] || $liveAttempts > 0 => self::POLL_BUSY_SECONDS,
                default => self::POLL_IDLE_SECONDS,
            },
        );
    }

    /**
     * A daemon holds its attempts in memory, so after a restart any it does not
     * report are gone. Fail those runs, so they do not hold its capacity forever.
     */
    private function failForgottenAttempts(AiRuntime $runtime, RuntimeSyncData $data): void
    {
        $reported = array_map(fn (RuntimeAttemptReportData $report): string => $report->attempt, $data->attempts);

        AiRunAttempt::query()
            ->with('run')
            ->where('runtime_id', $runtime->id)
            ->whereNull('finished_at')
            ->whereNotIn('public_id', $reported)
            ->get()
            ->each(function (AiRunAttempt $attempt): void {
                $wasFailed = $this->whileUnfinished($attempt, fn () => $this->finishAttempt(
                    $attempt,
                    AgentRunStatus::Failed,
                    ['error_code' => 'runtime_restarted'],
                ));

                if (! $wasFailed) {
                    return;
                }

                $this->postResult($attempt->run);
                $this->broadcastAgentRunChange->handle($attempt->run, startedOrEnded: true);
            });
    }

    /**
     * Take a report on one attempt: its steps, and once it ends, its result. A daemon's sync
     * sends these, and kviqi's server for a runtime it works for itself, such as Cursor Cloud.
     */
    public function applyReport(AiRuntime $runtime, RuntimeAttemptReportData $report): RuntimeAttemptAckData
    {
        $attempt = AiRunAttempt::query()
            ->with([
                'run.task',
                'run.agent' => fn (Relation $agent): Relation => $agent->withoutGlobalScopes()->select(['id', 'public_id', 'user_id']),
            ])
            ->where('public_id', $report->attempt)
            ->where('runtime_id', $runtime->id)
            ->first();

        if ($attempt === null || $attempt->finished_at !== null) {
            return $this->fencedAck($report, $attempt);
        }

        $wasApplied = $this->whileUnfinished($attempt, function () use ($attempt, $report): void {
            $this->storeEvents($attempt, $report->events);

            if ($report->state !== null) {
                $this->finishAttempt($attempt, $report->state, [
                    'summary' => $report->summary,
                    'review_verdict' => $report->state === AgentRunStatus::Succeeded && $attempt->run->agentKind() === AgentKind::CodeReview
                        ? $this->readReviewVerdict->handle($report->summary)
                        : null,
                    'error_code' => $report->error_code,
                    'usage' => $report->usage,
                    'cost_usd' => $this->costFromUsage($report->usage),
                ]);
            }
        });

        if (! $wasApplied) {
            return $this->fencedAck($report, $attempt);
        }

        if ($report->state === AgentRunStatus::Succeeded && filled($report->pull_request_url) && $attempt->run->purpose === AgentRunPurpose::Work) {
            $this->attachPullRequest($attempt->run, $report->pull_request_url);
        }

        if ($report->state !== null) {
            $this->postResult($attempt->run);
        }

        if ($report->events !== [] || $report->state !== null) {
            $this->broadcastAgentRunChange->handle($attempt->run, startedOrEnded: $report->state !== null);
        }

        return new RuntimeAttemptAckData(
            attempt: $attempt->public_id,
            acknowledged_seq: $attempt->last_seq,
            fenced: false,
        );
    }

    /**
     * Store events once each, so a daemon can safely resend a batch.
     *
     * @param  array<int, RuntimeEventData>  $events
     */
    private function storeEvents(AiRunAttempt $attempt, array $events): void
    {
        if ($events === []) {
            return;
        }

        AiRunEvent::query()->insertOrIgnore(array_map(fn (RuntimeEventData $event): array => [
            'stack_id' => $attempt->stack_id,
            'run_id' => $attempt->run_id,
            'attempt_id' => $attempt->id,
            'seq' => $event->seq,
            'type' => $event->type,
            'payload' => $this->encodePayload($event->payload),
            'created_at' => now(),
        ], $events));

        $attempt->update(['last_seq' => max($attempt->last_seq, ...array_map(
            fn (RuntimeEventData $event): int => $event->seq,
            $events,
        ))]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function encodePayload(array $payload): string
    {
        $encoded = json_encode($payload, JSON_THROW_ON_ERROR);

        return strlen($encoded) > self::MAX_PAYLOAD_BYTES ? '{"truncated":true}' : $encoded;
    }

    /**
     * A cancel or a resent report may have finished this attempt since it was read,
     * so do the work only if it is still unfinished, and say whether it was.
     */
    private function whileUnfinished(AiRunAttempt $attempt, Closure $work): bool
    {
        return DB::transaction(function () use ($attempt, $work): bool {
            $isUnfinished = AiRunAttempt::query()
                ->whereKey($attempt->id)
                ->whereNull('finished_at')
                ->lockForUpdate()
                ->first(['id']) !== null;

            if ($isUnfinished) {
                $work();
            }

            return $isUnfinished;
        });
    }

    private function fencedAck(RuntimeAttemptReportData $report, ?AiRunAttempt $attempt): RuntimeAttemptAckData
    {
        return new RuntimeAttemptAckData(
            attempt: $report->attempt,
            acknowledged_seq: (int) $attempt?->last_seq,
            fenced: true,
        );
    }

    /**
     * Attached before the result is posted, so the result can link it. Like posting the result,
     * a problem here must not fail the daemon's sync.
     */
    private function attachPullRequest(AiRun $run, string $url): void
    {
        rescue(fn () => $this->attachAgentPullRequest->handle($run, $url));
    }

    /**
     * The run has finished by now, so a problem posting its result, emailing a routine's answer,
     * moving its task to the container's done status, or counting it for its routine, must not
     * fail the daemon's sync.
     */
    private function postResult(AiRun $run): void
    {
        rescue(fn () => $this->moveAgentRunTask->finished($run));
        rescue(fn () => $this->postAgentRunResult->handle($run));
        rescue(fn () => $this->deliverRoutineAnswer->handle($run));
        rescue(fn () => $this->recordRoutineRunResult->handle($run));
    }

    /**
     * A daemon's report must never fail over a bad number, so ignore one that makes no sense.
     *
     * @param  array<string, mixed>|null  $usage
     */
    private function costFromUsage(?array $usage): ?float
    {
        $cost = $usage['total_cost_usd'] ?? null;

        return is_numeric($cost) && $cost >= 0 && $cost <= self::MAX_COST_USD ? (float) $cost : null;
    }

    /**
     * @param  array<string, mixed>  $outcome
     */
    private function finishAttempt(AiRunAttempt $attempt, AgentRunStatus $status, array $outcome): void
    {
        $attempt->update(['status' => $status, 'finished_at' => now()]);

        $attempt->run->update([
            'status' => $status,
            ...array_filter($outcome, fn (mixed $value): bool => $value !== null),
        ]);
    }

    /**
     * Claim queued runs waiting for this runtime. Slots the waiting runs leave free go
     * to due follow-ups, then to due routines, whose new runs are claimed in the same sync,
     * so neither crowds out queued work. A problem starting them must not fail the daemon's
     * sync; they wait for the next one.
     *
     * @return Collection<int, RunManifestData>
     */
    private function claimRuns(AiRuntime $runtime, int $freeSlots): Collection
    {
        if ($freeSlots === 0) {
            return collect();
        }

        $queuedRuns = AiRun::query()
            ->where('runtime_id', $runtime->id)
            ->where('status', AgentRunStatus::Queued)
            ->orderBy('id')
            ->limit($freeSlots)
            ->get();

        if ($queuedRuns->count() < $freeSlots) {
            $queuedRuns = $queuedRuns->concat(rescue(
                fn () => $this->startDueAgentFollowUps->handle($runtime, $freeSlots - $queuedRuns->count()),
                [],
            ));
        }

        if ($queuedRuns->count() < $freeSlots) {
            $queuedRuns = $queuedRuns->concat(rescue(
                fn () => $this->startDueRoutines->handle($runtime, $freeSlots - $queuedRuns->count()),
                [],
            ));
        }

        if ($queuedRuns->isNotEmpty()) {
            $this->issueRunToken->pruneExpired();
        }

        return $queuedRuns
            ->map(fn (AiRun $run): ?RunManifestData => $this->claimRun($runtime, $run))
            ->filter()
            ->values();
    }

    /**
     * Only the daemon whose update changes the row wins the run. The winner also
     * gets a run token for the tool gateway, which lives and dies with the attempt,
     * and the agent's skills, read once the run is claimed. A shared agent's run on a repository
     * also gets the stack's GitHub App login (`IssueRunGitHubLogin`); when it can't, the run fails
     * at once rather than use the machine's own login. kviqi's server claims runs this way
     * for a runtime it works for itself, such as Cursor Cloud.
     */
    public function claimRun(AiRuntime $runtime, AiRun $run): ?RunManifestData
    {
        $claim = DB::transaction(function () use ($runtime, $run): ?array {
            $claimed = AiRun::query()
                ->whereKey($run->id)
                ->where('status', AgentRunStatus::Queued)
                ->update(['status' => AgentRunStatus::Running]);

            if ($claimed === 0) {
                return null;
            }

            $attempt = AiRunAttempt::create([
                'public_id' => $this->generateAgentRunAttemptPublicId->handle(),
                'stack_id' => $run->stack_id,
                'run_id' => $run->id,
                'runtime_id' => $runtime->id,
                'status' => AgentRunStatus::Running,
                'started_at' => now(),
            ]);

            $gateway = $this->issueRunToken->handle($attempt, $run);

            return [$attempt, $gateway];
        });

        if ($claim === null) {
            return null;
        }

        [$attempt, $gateway] = $claim;

        try {
            $github = $this->issueRunGitHubLogin->handle($runtime, $run);
        } catch (GitHubAppUnavailable $unavailable) {
            $this->failClaimedAttempt($runtime, $attempt, $unavailable->getMessage());

            return null;
        } catch (Throwable $error) {
            report($error);
            $this->failClaimedAttempt($runtime, $attempt, __('kviqi could not get the run a GitHub login. Try again.'));

            return null;
        }

        rescue(fn () => $this->moveAgentRunTask->started($run));
        $this->broadcastAgentRunChange->handle($run, startedOrEnded: true);

        return RunManifestData::fromModels($run, $attempt, $gateway, skills: $this->runSkills->handle($run), github: $github);
    }

    /**
     * End a run this server claimed but can't hand over, as if its runtime reported the failure.
     */
    private function failClaimedAttempt(AiRuntime $runtime, AiRunAttempt $attempt, string $message): void
    {
        $errorCode = 'github_app_unavailable';

        $this->applyReport($runtime, RuntimeAttemptReportData::from([
            'attempt' => $attempt->public_id,
            'events' => [['seq' => 1, 'type' => 'run.failed', 'payload' => ['message' => $message, 'error_code' => $errorCode]]],
            'state' => AgentRunStatus::Failed->value,
            'error_code' => $errorCode,
        ]));
    }
}
