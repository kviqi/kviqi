<?php

namespace App\Actions\Routine\Helpers;

use App\Actions\Routine\CreateRoutine;
use App\Actions\Routine\Data\CreateRoutineData;
use App\Actions\Routine\Data\RoutineDeliveryData;
use App\Actions\Routine\Data\RoutinePermissionsData;
use App\Actions\Routine\Data\RoutineScheduleData;
use App\Actions\Routine\Data\UpdateRoutineData;
use App\Enums\RoutineAction;
use App\Enums\RoutineChangeProposal;
use App\Enums\RoutinePermission;
use App\Enums\RoutineStatus;
use App\Models\AiRoutine;
use App\Models\Container;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Builds what an agent proposes about routines, checked as the person it works for would be
 * checked doing it themselves, as the approval action that stores it: the routine's settings
 * (or the change) to carry out on approval, and a summary in words for the requester's card,
 * with what makes it risky marked: Do it actions, and emailing anyone.
 */
class RoutineProposal
{
    public function __construct(
        private readonly CreateRoutine $createRoutine,
        private readonly PrepareRoutineAttributes $prepareRoutineAttributes,
        private readonly RoutineInput $routineInput,
        private readonly DescribeRoutineSchedule $describeRoutineSchedule,
        private readonly RoutineDeliveryTargets $routineDeliveryTargets,
    ) {}

    /**
     * A new routine for the requester, checked as `CreateRoutine` checks it.
     *
     * @return array{routine: array<string, mixed>, summary: array<string, mixed>}
     *
     * @throws ValidationException with the plain reason it can't be made
     */
    public function forNew(User $requester, CreateRoutineData $data): array
    {
        $prepared = $this->createRoutine->check($requester, $data);
        $input = $data->toStoredInput();
        $schedule = RoutineScheduleData::fromStored($input['schedule']);
        $permissions = RoutinePermissionsData::fromStored($input['permissions']);

        return [
            'routine' => $input,
            'summary' => [
                'name' => $input['name'],
                'agent_name' => $prepared->agent->name,
                'schedule_description' => $this->describeRoutineSchedule->handle($schedule),
                'timezone' => $schedule->timezone,
                'scope_name' => $prepared->scope?->name,
                'instructions' => $input['instructions'],
                'skill_names' => $input['skill_names'],
                'permissions' => $input['permissions'],
                'delivery_description' => $this->routineDeliveryTargets->inWords(RoutineDeliveryData::fromStored($input['delivery']), $requester),
                'allowed_recipients' => $input['allowed_recipients'],
                'emails_anyone' => $permissions->emailsAnyone($input['allowed_recipients']),
            ],
        ];
    }

    /**
     * A change to one of the requester's routines, checked as the change itself is: an update
     * as `UpdateRoutine` checks it, keeping only the fields that change (and, for May do, the
     * actions that change), with their old and new values in words for the card.
     *
     * @param  array<string, mixed>  $arguments  the tool's arguments for an update
     * @return array{routine: array{id: int, public_id: string, name: string}, change: string, fields: array<string, mixed>, changes: list<array{field: string, from: string, to: string, becomes_do_it: bool}>, emails_anyone: bool}
     *
     * @throws ValidationException when the change can't be made, or changes nothing
     */
    public function forChange(User $requester, AiRoutine $routine, RoutineChangeProposal $change, array $arguments = []): array
    {
        match ($change) {
            RoutineChangeProposal::Pause => $routine->status === RoutineStatus::Paused ? $this->fail('The routine is already paused.') : null,
            RoutineChangeProposal::Resume => $routine->status === RoutineStatus::Active ? $this->fail('The routine is already running.') : null,
            default => null,
        };

        $current = $this->routineInput->fromRoutine($routine);
        $fields = $change === RoutineChangeProposal::Update ? $this->changedFields($requester, $current, $arguments) : [];
        $resulting = $this->routineInput->applied($current, $fields);

        return [
            'routine' => ['id' => (int) $routine->id, 'public_id' => $routine->public_id, 'name' => $routine->name],
            'change' => $change->value,
            'fields' => $fields,
            'changes' => $this->changesInWords($requester, $current, $fields),
            'emails_anyone' => in_array($change, [RoutineChangeProposal::Update, RoutineChangeProposal::Resume], true)
                && RoutinePermissionsData::fromStored((array) $resulting['permissions'])->emailsAnyone($resulting['allowed_recipients']),
        ];
    }

    /**
     * The fields an update changes, checked as `UpdateRoutine` checks the result. The agent
     * stays: a proposal only touches routines that use the proposing agent.
     *
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function changedFields(User $requester, array $current, array $arguments): array
    {
        unset($arguments['agent']);

        $proposed = UpdateRoutineData::validateAndCreate($this->routineInput->changed($current, $arguments));
        $this->prepareRoutineAttributes->handle($requester, $proposed);
        $proposedInput = $proposed->toStoredInput();
        $fields = [];

        foreach (RoutineInput::FIELDS as $field) {
            if ($field === 'permissions') {
                $changedActions = array_diff_assoc($proposedInput['permissions'], (array) $current['permissions']);

                if ($changedActions !== []) {
                    $fields['permissions'] = $changedActions;
                }
            } elseif ($proposedInput[$field] != $current[$field]) {
                $fields[$field] = $proposedInput[$field];
            }
        }

        return $fields === [] ? $this->fail('That changes nothing about the routine.') : $fields;
    }

    /**
     * Each changed field, old and new, in words, with May do actions that become Do it marked.
     *
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $fields
     * @return list<array{field: string, from: string, to: string, becomes_do_it: bool}>
     */
    private function changesInWords(User $requester, array $current, array $fields): array
    {
        $changes = [];

        foreach ($fields as $field => $to) {
            if ($field === 'permissions') {
                foreach ((array) $to as $action => $permission) {
                    $from = RoutinePermission::tryFrom((string) ($current['permissions'][$action] ?? '')) ?? RoutinePermission::Off;
                    $permission = RoutinePermission::from((string) $permission);

                    $changes[] = [
                        'field' => 'May do: '.Str::ucfirst(RoutineAction::from((string) $action)->value),
                        'from' => $from->label(),
                        'to' => $permission->label(),
                        'becomes_do_it' => $permission === RoutinePermission::DoIt,
                    ];
                }

                continue;
            }

            $changes[] = [
                'field' => $this->fieldLabel($field),
                'from' => $this->valueInWords($requester, $field, $current[$field]),
                'to' => $this->valueInWords($requester, $field, $to),
                'becomes_do_it' => false,
            ];
        }

        return $changes;
    }

    private function fieldLabel(string $field): string
    {
        return match ($field) {
            'container_public_id' => 'Scope',
            'skill_names' => 'Skills',
            'delivery' => 'Delivers to',
            'allowed_recipients' => 'Allowed recipients',
            default => Str::headline($field),
        };
    }

    private function valueInWords(User $requester, string $field, mixed $value): string
    {
        return match ($field) {
            'schedule' => $this->scheduleInWords(RoutineScheduleData::fromStored((array) $value)),
            'container_public_id' => $value === null ? 'No scope' : (string) (Container::query()->withoutGlobalScope('stack')->where('public_id', $value)->value('name') ?? $value),
            'skill_names' => $value === [] ? 'None' : implode(', ', (array) $value),
            'delivery' => $this->routineDeliveryTargets->inWords(RoutineDeliveryData::fromStored((array) $value), $requester),
            'allowed_recipients' => $value === null ? 'Anyone' : implode(', ', (array) $value),
            default => (string) $value,
        };
    }

    private function scheduleInWords(RoutineScheduleData $schedule): string
    {
        return $this->describeRoutineSchedule->handle($schedule).' ('.$schedule->timezone.')';
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['change' => [$message]]);
    }
}
