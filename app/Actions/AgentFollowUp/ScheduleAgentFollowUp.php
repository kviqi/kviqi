<?php

namespace App\Actions\AgentFollowUp;

use App\Actions\AgentFollowUp\Data\AgentFollowUpData;
use App\Actions\AgentFollowUp\Data\ScheduleAgentFollowUpData;
use App\Actions\AgentFollowUp\Helpers\GenerateAgentFollowUpPublicId;
use App\Enums\AgentFollowUpStatus;
use App\Models\AiAgent;
use App\Models\AiFollowUp;
use App\Models\AiRun;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleAgentFollowUp
{
    /**
     * How many follow-ups may wait at once for one agent and one person.
     */
    public const int MAX_OPEN = 5;

    public function __construct(
        private readonly GenerateAgentFollowUpPublicId $generateAgentFollowUpPublicId,
    ) {}

    /**
     * Store a follow-up for a run's agent, for the person who started the run. When the
     * agent's runtime syncs after it is due, the server queues a run for it. It answers in the
     * run's conversation only when that is a direct one; a run in a chat follows up in the
     * person's direct conversation with the agent, like its other messages.
     *
     * @param  User  $requester  the person who started the run, as `RunGatewayContext::viewer()` checked them
     * @param  Task|null  $task  a task the run may reach, which the follow-up is about
     *
     * @throws ValidationException when the agent already has the most open follow-ups for this person
     */
    public function handle(AiRun $run, User $requester, ScheduleAgentFollowUpData $data, ?Task $task = null): AgentFollowUpData
    {
        $dueAt = $data->due_in_hours !== null
            ? now()->addHours($data->due_in_hours)
            : CarbonImmutable::parse((string) $data->due_at);

        $followUp = DB::transaction(function () use ($run, $requester, $data, $task, $dueAt): AiFollowUp {
            AiAgent::query()
                ->withoutGlobalScope('stack')
                ->withTrashed()
                ->whereKey($run->agent_id)
                ->lockForUpdate()
                ->first(['id']);

            $openCount = AiFollowUp::query()
                ->withoutGlobalScope('stack')
                ->where('agent_id', $run->agent_id)
                ->where('requested_by', $requester->id)
                ->where('status', AgentFollowUpStatus::Scheduled)
                ->count();

            if ($openCount >= self::MAX_OPEN) {
                throw ValidationException::withMessages([
                    'note' => ['You already have '.self::MAX_OPEN.' follow-ups waiting for this person, which is the most you can have.'],
                ]);
            }

            return AiFollowUp::create([
                'public_id' => $this->generateAgentFollowUpPublicId->handle(),
                'stack_id' => $run->stack_id,
                'agent_id' => $run->agent_id,
                'requested_by' => $requester->id,
                'task_id' => $task?->id,
                'conversation_id' => $this->directConversationId($run),
                'due_at' => $dueAt,
                'note' => $data->note,
                'status' => AgentFollowUpStatus::Scheduled,
            ]);
        });

        return AgentFollowUpData::fromModel($followUp->setRelation('task', $task));
    }

    private function directConversationId(AiRun $run): ?int
    {
        if ($run->conversation_id === null) {
            return null;
        }

        $conversation = $run->conversation()->withoutGlobalScope('stack')->first();

        return $conversation === null || ! $conversation->isDirect() ? null : $conversation->id;
    }
}
