<?php

namespace App\Actions\Routine\Helpers;

use App\Actions\Container\Helpers\ApplyVisibleContainersScope;
use App\Actions\Routine\Data\RoutineAgentData;
use App\Actions\Routine\Data\RoutineCreatorData;
use App\Actions\Routine\Data\RoutineData;
use App\Actions\Routine\Data\RoutineDeliveryData;
use App\Actions\Routine\Data\RoutineScopeData;
use App\Mcp\Access\ToolAccess;
use App\Models\AiRoutine;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Builds routines as one viewer sees them, in a few queries for any number of routines: the
 * scopes, chats and tasks they name are shown only when the viewer can see them.
 */
class BuildRoutineData
{
    /**
     * The relations `many()` and `one()` read.
     *
     * @var list<string>
     */
    public const array RELATIONS = ['agent.user', 'owner', 'lastRun:id,status'];

    public function __construct(
        private readonly DescribeRoutineSchedule $describeRoutineSchedule,
        private readonly ApplyVisibleContainersScope $applyVisibleContainersScope,
        private readonly RoutineDeliveryTargets $routineDeliveryTargets,
        private readonly ProposingRuns $proposingRuns,
    ) {}

    public function one(AiRoutine $routine, User $viewer): RoutineData
    {
        return $this->many(new EloquentCollection([$routine]), $viewer)->sole();
    }

    /**
     * @param  EloquentCollection<int, AiRoutine>  $routines
     * @return Collection<int, RoutineData>
     */
    public function many(EloquentCollection $routines, User $viewer): Collection
    {
        $routines->loadMissing(self::RELATIONS);
        $viewer = ToolAccess::withinOwnStack($viewer);

        $containerIds = $routines->pluck('container_id')->filter()->unique()->values();
        $scopes = $containerIds->isEmpty() ? collect() : $this->applyVisibleContainersScope
            ->handle(Container::query()->withoutGlobalScope('stack')->whereIn('id', $containerIds), $viewer)
            ->get(['id', 'public_id', 'name'])
            ->keyBy('id');

        $deliveries = $routines->values()->map(fn (AiRoutine $routine): RoutineDeliveryData => $routine->deliveryData());
        $targetNames = $this->routineDeliveryTargets->names($deliveries, $viewer);

        $inboxConversations = $this->inboxConversations($routines, $deliveries, $viewer);
        $creators = $this->creators($routines, $viewer);

        return $routines->values()->map(function (AiRoutine $routine, int $index) use ($viewer, $scopes, $deliveries, $targetNames, $inboxConversations, $creators): RoutineData {
            $schedule = $routine->scheduleData();
            $delivery = $deliveries[$index];
            $scope = $routine->container_id !== null ? $scopes->get($routine->container_id) : null;
            $isOwn = (int) $routine->owner_user_id === (int) $viewer->id;

            return new RoutineData(
                public_id: $routine->public_id,
                name: $routine->name,
                instructions: $routine->instructions,
                status: $routine->status,
                paused_reason: $routine->paused_reason,
                agent: RoutineAgentData::fromModel($routine->agent),
                owner_name: $routine->owner?->name,
                is_own: $isOwn,
                scope: $scope === null ? null : new RoutineScopeData(public_id: $scope->public_id, name: $scope->name),
                schedule: $schedule,
                schedule_description: $this->describeRoutineSchedule->handle($schedule),
                skill_names: $routine->skill_names ?? [],
                permissions: $routine->permissionsData(),
                allowed_recipients: $routine->allowed_recipients,
                delivery: $delivery,
                delivery_target_name: $this->routineDeliveryTargets->name($delivery, $targetNames),
                inbox_conversation_public_id: $delivery->kind->answersInInbox() && $isOwn && $routine->owner !== null && $routine->agent->user !== null
                    ? $inboxConversations->get(Conversation::pairKey($routine->owner, $routine->agent->user))
                    : null,
                next_run_at: $routine->next_run_at?->toIso8601String(),
                last_run_at: $routine->last_run_at?->toIso8601String(),
                last_run_status: $routine->lastRun?->status,
                failure_count: $routine->failure_count,
                can_edit: $viewer->can('update', $routine),
                can_manage: $viewer->can('pause', $routine),
                created_at: $routine->created_at->toIso8601String(),
                created_by: $routine->created_by_run_id === null ? null : $creators->get($routine->created_by_run_id),
            );
        });
    }

    /**
     * The agent runs that proposed the viewer's own routines, keyed by run id.
     *
     * @param  EloquentCollection<int, AiRoutine>  $routines
     * @return Collection<int, RoutineCreatorData>
     */
    private function creators(EloquentCollection $routines, User $viewer): Collection
    {
        $runIds = $routines
            ->filter(fn (AiRoutine $routine): bool => $routine->created_by_run_id !== null && (int) $routine->owner_user_id === (int) $viewer->id)
            ->pluck('created_by_run_id')
            ->values();

        return $this->proposingRuns->handle($runIds);
    }

    /**
     * The viewer's existing conversations with the agents of their own inbox routines, keyed by
     * pair key. Reading never creates one: a routine's first run does.
     *
     * @param  EloquentCollection<int, AiRoutine>  $routines
     * @param  Collection<int, RoutineDeliveryData>  $deliveries
     * @return Collection<string, string>
     */
    private function inboxConversations(EloquentCollection $routines, Collection $deliveries, User $viewer): Collection
    {
        $pairKeys = $routines->values()
            ->filter(fn (AiRoutine $routine, int $index): bool => $deliveries[$index]->kind->answersInInbox()
                && (int) $routine->owner_user_id === (int) $viewer->id
                && $routine->owner !== null
                && $routine->agent->user !== null)
            ->map(fn (AiRoutine $routine): string => Conversation::pairKey($routine->owner, $routine->agent->user))
            ->unique()
            ->values();

        if ($pairKeys->isEmpty()) {
            return collect();
        }

        return Conversation::query()
            ->withoutGlobalScope('stack')
            ->whereIn('pair_key', $pairKeys)
            ->withParticipant($viewer)
            ->pluck('public_id', 'pair_key');
    }
}
