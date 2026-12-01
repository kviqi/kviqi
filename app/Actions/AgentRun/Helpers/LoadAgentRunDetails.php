<?php

namespace App\Actions\AgentRun\Helpers;

use App\Models\AiRun;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Loads what `AgentRunData` reads: the machine, the agent and its user for the picture,
 * who asked, the comments that started the run and hold its result, when the run started
 * and ended, its answer and, only while it is active, its latest progress.
 */
class LoadAgentRunDetails
{
    /** @var list<string> */
    private const array RELATIONS = [
        'runtime',
        'agent.user',
        'requester:id,name,avatar_emoji',
        'comment:id,public_id',
        'resultComment:id,public_id',
        'latestMessageEvent',
    ];

    /**
     * @param  Builder<AiRun>  $runs
     * @return Builder<AiRun>
     */
    public function query(Builder $runs): Builder
    {
        return $runs
            ->with(self::RELATIONS)
            ->withMin('attempts', 'started_at')
            ->withMax('attempts', 'finished_at')
            ->afterQuery(fn (Collection $loaded) => $this->loadProgress($loaded));
    }

    public function model(AiRun $run): AiRun
    {
        $run
            ->load(self::RELATIONS)
            ->loadMin('attempts', 'started_at')
            ->loadMax('attempts', 'finished_at');

        $this->loadProgress($run->newCollection([$run]));

        return $run;
    }

    /**
     * A finished run shows no progress, so only active runs load their latest progress event.
     *
     * @param  Collection<int, AiRun>  $runs
     * @return Collection<int, AiRun>
     */
    private function loadProgress(Collection $runs): Collection
    {
        $runs->reject(fn (AiRun $run): bool => $run->status->isTerminal())->load('latestProgressEvent');

        return $runs;
    }
}
