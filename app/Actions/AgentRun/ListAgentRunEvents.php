<?php

namespace App\Actions\AgentRun;

use App\Actions\AgentRun\Data\AgentRunEventData;
use App\Models\AiRun;
use App\Models\AiRunEvent;
use Illuminate\Support\Collection;

class ListAgentRunEvents
{
    /**
     * @return Collection<int, AgentRunEventData>
     */
    public function handle(AiRun $run): Collection
    {
        return $run->events()
            ->orderBy('attempt_id')
            ->orderBy('seq')
            ->get()
            ->map(fn (AiRunEvent $event): AgentRunEventData => AgentRunEventData::fromModel($event));
    }
}
