<?php

namespace App\Models;

use App\Actions\Routine\Data\RoutineDeliveryData;
use App\Actions\Routine\Data\RoutinePermissionsData;
use App\Actions\Routine\Data\RoutineScheduleData;
use App\Enums\GatewayTool;
use App\Enums\RoutineAction;
use App\Enums\RoutinePermission;
use App\Enums\RoutineStatus;
use App\Models\Concerns\BelongsToStack;
use Database\Factories\AiRoutineFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A stored job an agent does on a schedule, as its owner: what to do, what it may do and
 * where its answer goes. When its agent's runtime syncs after `next_run_at`, the server
 * queues one run for it (`StartDueRoutines`).
 *
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property int $owner_user_id
 * @property int $agent_id
 * @property int|null $container_id the scope: one project, list or sprint the routine covers
 * @property string $name
 * @property string $instructions
 * @property list<string> $skill_names
 * @property array<string, mixed> $schedule as `RoutineScheduleData::toStored()` stores it
 * @property array<string, string> $permissions each `RoutineAction` value mapped to a `RoutinePermission` value
 * @property list<string>|null $allowed_recipients who `send_email` may write to: lower-case addresses, or `@domain`; null for anyone
 * @property array<string, mixed> $delivery as `RoutineDeliveryData::toStored()` stores it
 * @property RoutineStatus $status
 * @property string|null $paused_reason
 * @property Carbon|null $next_run_at
 * @property Carbon|null $last_run_at
 * @property int|null $last_run_id
 * @property int $failure_count
 * @property int|null $created_by_run_id the run of the agent that proposed it (slice 3)
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 */
#[Unguarded]
class AiRoutine extends Model
{
    /** @use HasFactory<AiRoutineFactory> */
    use BelongsToStack, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'skill_names' => 'array',
            'schedule' => 'array',
            'permissions' => 'array',
            'allowed_recipients' => 'array',
            'delivery' => 'array',
            'status' => RoutineStatus::class,
            'next_run_at' => 'datetime',
            'last_run_at' => 'datetime',
            'failure_count' => 'integer',
        ];
    }

    /**
     * Use the opaque public id in route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function scheduleData(): RoutineScheduleData
    {
        return RoutineScheduleData::fromStored($this->schedule);
    }

    public function permissionsData(): RoutinePermissionsData
    {
        return RoutinePermissionsData::fromStored($this->permissions ?? []);
    }

    public function deliveryData(): RoutineDeliveryData
    {
        return RoutineDeliveryData::fromStored($this->delivery ?? []);
    }

    /**
     * What the routine's runs may do about this action. A deleted routine may do nothing.
     */
    public function permission(RoutineAction $action): RoutinePermission
    {
        return $this->trashed() ? RoutinePermission::Off : $this->permissionsData()->for($action);
    }

    /**
     * The grant each of its runs carries (`AiRun::$tool_modes`): reading tools act, the write
     * tools follow the routine's permissions, those that change tasks are off without a scope,
     * and it never schedules follow-ups or reads or proposes routines. A tool that neither
     * reads (`GatewayTool::isForPlanning()`) nor has a `RoutineAction` is off.
     *
     * @return array<string, string>
     */
    public function toolModes(): array
    {
        return collect(GatewayTool::cases())
            ->mapWithKeys(fn (GatewayTool $tool): array => [$tool->value => $this->toolMode($tool)->value])
            ->all();
    }

    private function toolMode(GatewayTool $tool): RoutinePermission
    {
        if ($tool === GatewayTool::ScheduleFollowUp || $tool->isRoutineTool()) {
            return RoutinePermission::Off;
        }

        $action = RoutineAction::forTool($tool);

        return match (true) {
            $action === null => $tool->isForPlanning() ? RoutinePermission::DoIt : RoutinePermission::Off,
            $action->needsScope() && $this->container_id === null => RoutinePermission::Off,
            default => $this->permission($action),
        };
    }

    /**
     * Whether one of its runs is queued or running, so another must not start.
     */
    public function hasRunInFlight(): bool
    {
        return $this->runs()->withoutGlobalScope('stack')->active()->exists();
    }

    /**
     * The person it runs as. Its runs see what they see, and its approvals go to them.
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    /**
     * The agent that does the work, even after it was deleted.
     *
     * @return BelongsTo<AiAgent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'agent_id')->withTrashed();
    }

    /**
     * @return BelongsTo<AiRun, $this>
     */
    public function lastRun(): BelongsTo
    {
        return $this->belongsTo(AiRun::class, 'last_run_id');
    }

    /**
     * @return HasMany<AiRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(AiRun::class, 'routine_id');
    }
}
