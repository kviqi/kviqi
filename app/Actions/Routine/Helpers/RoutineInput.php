<?php

namespace App\Actions\Routine\Helpers;

use App\Enums\RoutineDeliveryKind;
use App\Enums\RoutineTemplate;
use App\Models\AiRoutine;
use App\Models\Container;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * A routine's settings in the shape `CreateRoutineData` and `UpdateRoutineData` take, from the
 * arguments MCP tools take (agent, name, instructions, schedule, scope, skills, permissions,
 * delivery, allowed_recipients, template, timezone) or from a routine as it is. The personal
 * tools and the agent gateway's proposals share it.
 */
class RoutineInput
{
    /**
     * The fields a routine's settings have, as the Data classes name them.
     *
     * @var list<string>
     */
    public const array FIELDS = ['agent_public_id', 'name', 'instructions', 'schedule', 'container_public_id', 'skill_names', 'permissions', 'delivery', 'allowed_recipients'];

    public function __construct(
        private readonly RoutineMail $routineMail,
    ) {}

    /**
     * A new routine from tool arguments. A template fills the name, instructions, skills,
     * schedule, permissions and delivery the arguments leave out; its schedule needs a time zone,
     * and it needs a scope.
     *
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     *
     * @throws ValidationException when the template is unknown, or lacks its scope or time zone
     */
    public function forNew(array $arguments, ?User $owner = null): array
    {
        $template = $this->template($arguments);

        if ($template !== null && blank($arguments['scope'] ?? null)) {
            throw ValidationException::withMessages(['scope' => ['A template reports on one project: give its id as scope, from list_containers.']]);
        }

        return array_filter([
            'agent_public_id' => $arguments['agent'] ?? null,
            'name' => $arguments['name'] ?? $template?->label(),
            'instructions' => $arguments['instructions'] ?? $template?->instructions(),
            'schedule' => $arguments['schedule'] ?? ($template === null ? null : $this->templateSchedule($arguments, $template)),
            'container_public_id' => $arguments['scope'] ?? null,
            'skill_names' => $arguments['skills'] ?? ($template === null ? null : [$template->skillName()]),
            'permissions' => $this->templatePermissions($arguments, $template),
            'delivery' => $this->templateDelivery($arguments, $template, $owner),
            'allowed_recipients' => $arguments['allowed_recipients'] ?? null,
        ], fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /**
     * Settings with the tool arguments given changed: a schedule or delivery given replaces the
     * old one whole, permissions given change only the actions they name, and scope "" removes
     * the scope.
     *
     * @param  array<string, mixed>  $current  from `fromRoutine()`
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function changed(array $current, array $arguments): array
    {
        $fields = array_filter([
            'agent_public_id' => $arguments['agent'] ?? null,
            'name' => $arguments['name'] ?? null,
            'instructions' => $arguments['instructions'] ?? null,
            'schedule' => $arguments['schedule'] ?? null,
            'skill_names' => $arguments['skills'] ?? null,
            'permissions' => $arguments['permissions'] ?? null,
            'delivery' => $arguments['delivery'] ?? null,
        ], fn (mixed $value): bool => $value !== null);

        if (array_key_exists('scope', $arguments)) {
            $fields['container_public_id'] = $arguments['scope'] === '' ? null : $arguments['scope'];
        }

        if (array_key_exists('allowed_recipients', $arguments)) {
            $fields['allowed_recipients'] = $arguments['allowed_recipients'];
        }

        return $this->applied($current, $fields);
    }

    /**
     * Settings with these fields applied: each replaces the old value, but permissions change
     * only the actions they name.
     *
     * @param  array<string, mixed>  $current  from `fromRoutine()`
     * @param  array<string, mixed>  $fields  in the Data classes' names
     * @return array<string, mixed>
     */
    public function applied(array $current, array $fields): array
    {
        return [
            ...$current,
            ...$fields,
            'permissions' => [...((array) $current['permissions']), ...((array) ($fields['permissions'] ?? []))],
        ];
    }

    /**
     * The routine's settings as they are now.
     *
     * @return array{agent_public_id: string, name: string, instructions: string, schedule: array<string, mixed>, container_public_id: string|null, skill_names: list<string>, permissions: array<string, string>, delivery: array<string, mixed>, allowed_recipients: list<string>|null}
     */
    public function fromRoutine(AiRoutine $routine): array
    {
        return [
            'agent_public_id' => $routine->agent->public_id,
            'name' => $routine->name,
            'instructions' => $routine->instructions,
            'schedule' => $routine->scheduleData()->toStored(),
            'container_public_id' => $routine->container_id === null
                ? null
                : Container::query()->withoutGlobalScope('stack')->whereKey($routine->container_id)->value('public_id'),
            'skill_names' => $routine->skill_names ?? [],
            'permissions' => $routine->permissionsData()->toStored(),
            'delivery' => $routine->deliveryData()->toStored(),
            'allowed_recipients' => $routine->allowed_recipients,
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     *
     * @throws ValidationException when there is no template with that key
     */
    private function template(array $arguments): ?RoutineTemplate
    {
        $key = $arguments['template'] ?? null;

        if ($key === null || $key === '') {
            return null;
        }

        return RoutineTemplate::tryFrom((string) $key)
            ?? throw ValidationException::withMessages(['template' => ['There is no template "'.$key.'". list_routine_templates has them.']]);
    }

    /**
     * The template's schedule in the time zone given.
     *
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     *
     * @throws ValidationException when no time zone is given
     */
    private function templateSchedule(array $arguments, RoutineTemplate $template): array
    {
        $timezone = $arguments['timezone'] ?? null;

        if (! is_string($timezone) || $timezone === '') {
            throw ValidationException::withMessages(['timezone' => ['Give the time zone for the template\'s schedule, such as "Europe/Copenhagen", or a schedule of your own.']]);
        }

        return $template->schedule($timezone)->toStored();
    }

    /**
     * Permissions from the template merged with any explicit overrides in the arguments.
     *
     * @param  array<string, mixed>  $arguments
     */
    private function templatePermissions(array $arguments, ?RoutineTemplate $template): mixed
    {
        if ($template === null) {
            return $arguments['permissions'] ?? null;
        }

        $defaults = $template->permissions()->toStored();

        if (! array_key_exists('permissions', $arguments) || $arguments['permissions'] === null) {
            return $defaults;
        }

        return is_array($arguments['permissions'])
            ? [...$defaults, ...$arguments['permissions']]
            : $arguments['permissions'];
    }

    /**
     * Delivery from the arguments, or the template's suggested email delivery to the owner when
     * mail is available (falling back to inbox otherwise).
     *
     * @param  array<string, mixed>  $arguments
     */
    private function templateDelivery(array $arguments, ?RoutineTemplate $template, ?User $owner): mixed
    {
        if (array_key_exists('delivery', $arguments) && $arguments['delivery'] !== null) {
            return $arguments['delivery'];
        }

        if ($template === null || $template->deliveryKind() !== RoutineDeliveryKind::Email) {
            return null;
        }

        if ($owner === null || blank($owner->email) || ! $this->routineMail->isAvailable((int) $owner->stack_id)) {
            return null;
        }

        return [
            'kind' => RoutineDeliveryKind::Email->value,
            'addresses' => [$owner->email],
        ];
    }
}
