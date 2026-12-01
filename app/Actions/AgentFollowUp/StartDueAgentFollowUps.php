<?php

namespace App\Actions\AgentFollowUp;

use App\Actions\AgentRun\Helpers\QueueAgentRun;
use App\Actions\Conversation\Helpers\FindOrCreateDirectConversation;
use App\Actions\Task\Helpers\VisibleTask;
use App\Enums\AgentFollowUpStatus;
use App\Models\AiAgent;
use App\Models\AiFollowUp;
use App\Models\AiRun;
use App\Models\AiRuntime;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class StartDueAgentFollowUps
{
    /**
     * How many due follow-ups one sync looks at before keeping one per agent.
     */
    private const int CANDIDATE_LIMIT = 50;

    public function __construct(
        private readonly QueueAgentRun $queueAgentRun,
        private readonly FindOrCreateDirectConversation $findOrCreateDirectConversation,
        private readonly VisibleTask $visibleTask,
    ) {}

    /**
     * Turn due follow-ups of this runtime's agents into queued runs, oldest first, at most
     * one per agent and at most `$room` in all. Each follow-up starts once, even when two
     * syncs race: only the one whose conditional update changes the row starts it. Its run
     * answers in the person's conversation with the agent. Returns the queued runs, which
     * `SyncRuntime` claims in the same sync.
     *
     * @return Collection<int, AiRun>
     */
    public function handle(AiRuntime $runtime, int $room): Collection
    {
        $runs = collect();

        if ($room <= 0) {
            return $runs;
        }

        AiFollowUp::query()
            ->withoutGlobalScope('stack')
            ->whereIn('agent_id', AiAgent::query()->withoutGlobalScope('stack')->withTrashed()->where('runtime_id', $runtime->id)->select('id'))
            ->where('status', AgentFollowUpStatus::Scheduled)
            ->where('due_at', '<=', now())
            ->orderBy('due_at')
            ->orderBy('id')
            ->limit(self::CANDIDATE_LIMIT)
            ->get()
            ->unique('agent_id')
            ->each(function (AiFollowUp $followUp) use ($room, $runs): bool {
                $run = $this->startOrCancel($followUp);

                if ($run !== null) {
                    $runs->push($run);
                }

                return $runs->count() < $room;
            });

        return $runs;
    }

    /**
     * A follow-up that fails to start is cancelled and reported, so it can't block the ones behind it.
     */
    private function startOrCancel(AiFollowUp $followUp): ?AiRun
    {
        try {
            return $this->start($followUp);
        } catch (Throwable $exception) {
            report($exception);

            return $this->cancel($followUp, AgentFollowUpStatus::Scheduled);
        }
    }

    /**
     * Start one follow-up, or cancel it when its agent is no longer the person's own usable agent.
     * Its task comes along only while the person can still see it.
     */
    private function start(AiFollowUp $followUp): ?AiRun
    {
        return DB::transaction(function () use ($followUp): ?AiRun {
            $claimed = AiFollowUp::query()
                ->withoutGlobalScope('stack')
                ->whereKey($followUp->id)
                ->where('status', AgentFollowUpStatus::Scheduled)
                ->update(['status' => AgentFollowUpStatus::Started]);

            if ($claimed === 0) {
                return null;
            }

            $requester = $followUp->requester;

            if ($requester === null) {
                return $this->cancel($followUp, AgentFollowUpStatus::Started);
            }

            $agent = AiAgent::query()
                ->with('user')
                ->usableBy($requester)
                ->whereKey($followUp->agent_id)
                ->first();

            if ($agent === null) {
                return $this->cancel($followUp, AgentFollowUpStatus::Started);
            }

            $run = $this->queueAgentRun->inConversation(
                $requester,
                $agent,
                $followUp->conversation ?? $this->findOrCreateDirectConversation->handle($requester, $agent->user),
                'Follow up: '.$followUp->note,
                $this->visibleTask->handle($requester, $followUp->task),
            );

            $followUp->update(['run_id' => $run->id]);

            return $run;
        });
    }

    /**
     * Cancel the follow-up only while it is still in the status this sync left it in, so a
     * failed start never cancels one that another sync has started meanwhile.
     */
    private function cancel(AiFollowUp $followUp, AgentFollowUpStatus $expected): null
    {
        AiFollowUp::query()
            ->withoutGlobalScope('stack')
            ->whereKey($followUp->id)
            ->where('status', $expected)
            ->update(['status' => AgentFollowUpStatus::Cancelled]);

        return null;
    }
}
