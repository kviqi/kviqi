<?php

namespace App\Actions\Routine\Helpers;

use App\Actions\Routine\Data\CreateRoutineData;
use App\Enums\RoutineAction;
use App\Enums\RoutineDeliveryKind;
use App\Enums\RoutinePermission;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class PrepareRoutineAttributes
{
    public function __construct(
        private readonly RoutineAccess $routineAccess,
        private readonly RoutineMail $routineMail,
    ) {}

    /**
     * Check a routine's settings as its owner, and return them as the routine stores them, with
     * the agent and scope they resolved to:
     * the agent must be one they may run, the scope a container they can see, the skills ones
     * the agent gets, and the answer must go somewhere they can reach. Actions that change
     * tasks need a scope to act in, and email needs a server that can send it.
     *
     * @throws ValidationException with a plain message on the field that is wrong
     */
    public function handle(User $owner, CreateRoutineData $data): PreparedRoutine
    {
        $input = $data->toStoredInput();
        $agent = $this->routineAccess->agent($owner, $data->agent_public_id);
        $scope = $this->routineAccess->scope($owner, $data->container_public_id);
        $permissions = $data->permissionsOrDefault();
        $delivery = $data->deliveryOrDefault();

        $this->routineAccess->ensureSkills($agent, $scope, $input['skill_names']);

        if ($scope === null) {
            foreach (RoutineAction::cases() as $action) {
                if ($action->needsScope() && $permissions->for($action) !== RoutinePermission::Off) {
                    throw ValidationException::withMessages([
                        'permissions.'.$action->value => ['Comment, Tasks, Statuses and Files act in the routine\'s scope. Pick a project, list or sprint first, or keep them off.'],
                    ]);
                }
            }
        }

        $this->routineAccess->ensureDelivery($owner, $delivery, $scope);

        if ($delivery->kind === RoutineDeliveryKind::Email) {
            $this->routineMail->ensureAvailable('delivery.kind', (int) $owner->stack_id);
        }

        if ($permissions->email !== RoutinePermission::Off) {
            $this->routineMail->ensureAvailable('permissions.email', (int) $owner->stack_id);
        }

        return new PreparedRoutine(
            attributes: [
                'agent_id' => (int) $agent->id,
                'container_id' => $scope === null ? null : (int) $scope->id,
                'name' => $input['name'],
                'instructions' => $input['instructions'],
                'skill_names' => $input['skill_names'],
                'schedule' => $input['schedule'],
                'permissions' => $input['permissions'],
                'delivery' => $input['delivery'],
                'allowed_recipients' => $input['allowed_recipients'],
            ],
            agent: $agent,
            scope: $scope,
        );
    }

    /**
     * The actions these permissions set to Do it, for the change log.
     *
     * @param  array<string, string>  $permissions
     * @return list<string>
     */
    public static function doItActions(array $permissions): array
    {
        return array_keys(array_filter($permissions, fn (string $permission): bool => $permission === RoutinePermission::DoIt->value));
    }
}
