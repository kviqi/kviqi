<?php

namespace App\Actions\Routine\Data;

use App\Actions\Routine\Helpers\EmailAddresses;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A new routine: the agent that does it, its name, schedule and instructions, and optionally
 * the skills it should use, its scope (one project, list or sprint), what it may do and where
 * its answer goes. Leaving out `permissions` keeps every action off, and leaving out
 * `delivery` sends the answer to the owner's inbox. `allowed_recipients`, when set, are the
 * only ones `send_email` may write to.
 */
#[TypeScript]
class CreateRoutineData extends Data
{
    public const int MAX_NAME_LENGTH = 120;

    public const int MAX_INSTRUCTIONS_LENGTH = 10000;

    public const int MAX_SKILLS = 10;

    public const int MAX_ALLOWED_RECIPIENTS = 50;

    /**
     * @param  list<string>  $skill_names
     * @param  list<string>|null  $allowed_recipients  who `send_email` may write to: addresses, or `@domain` for a whole domain
     */
    public function __construct(
        public readonly string $agent_public_id,
        public readonly string $name,
        public readonly string $instructions,
        public readonly RoutineScheduleData $schedule,
        public readonly ?string $container_public_id = null,
        public readonly array $skill_names = [],
        public readonly ?RoutinePermissionsData $permissions = null,
        public readonly ?RoutineDeliveryData $delivery = null,
        public readonly ?array $allowed_recipients = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'agent_public_id' => ['bail', 'required', 'string', 'max:32'],
            'name' => ['bail', 'required', 'string', 'max:'.self::MAX_NAME_LENGTH],
            'instructions' => ['bail', 'required', 'string', 'max:'.self::MAX_INSTRUCTIONS_LENGTH],
            'schedule' => ['required', 'array'],
            'container_public_id' => ['nullable', 'string', 'max:32'],
            'skill_names' => ['sometimes', 'array', 'list', 'max:'.self::MAX_SKILLS],
            'skill_names.*' => ['required', 'string', 'max:255', 'distinct'],
            'permissions' => ['nullable', 'array'],
            'delivery' => ['nullable', 'array'],
            'allowed_recipients' => ['nullable', 'array', 'list', 'max:'.self::MAX_ALLOWED_RECIPIENTS],
            'allowed_recipients.*' => ['bail', 'required', 'string', 'max:255', 'regex:'.EmailAddresses::ADDRESS_OR_DOMAIN],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'schedule.required' => 'Give the routine a schedule: frequency, time and time zone.',
            'skill_names.max' => 'A routine can name at most '.self::MAX_SKILLS.' skills.',
            'allowed_recipients.max' => 'A routine can have at most '.self::MAX_ALLOWED_RECIPIENTS.' allowed recipients.',
            'allowed_recipients.*.regex' => 'An allowed recipient is an email address, such as anna@supplier.dk, or a whole domain, such as @supplier.dk.',
        ];
    }

    /**
     * The settings as a routine keeps them, in this class's shape: names and instructions
     * trimmed, skills once each, schedule, permissions and delivery normalized, allowed recipients
     * lower-case or null for anyone. The one place that shape is made.
     *
     * @return array{agent_public_id: string, name: string, instructions: string, schedule: array<string, mixed>, container_public_id: string|null, skill_names: list<string>, permissions: array<string, string>, delivery: array<string, mixed>, allowed_recipients: list<string>|null}
     */
    public function toStoredInput(): array
    {
        $allowedRecipients = EmailAddresses::normalize($this->allowed_recipients ?? []);

        return [
            'agent_public_id' => $this->agent_public_id,
            'name' => trim($this->name),
            'instructions' => trim($this->instructions),
            'schedule' => $this->schedule->toStored(),
            'container_public_id' => $this->container_public_id,
            'skill_names' => array_values(array_unique(array_filter(array_map('trim', $this->skill_names), fn (string $name): bool => $name !== ''))),
            'permissions' => $this->permissionsOrDefault()->toStored(),
            'delivery' => $this->deliveryOrDefault()->toStored(),
            'allowed_recipients' => $allowedRecipients === [] ? null : $allowedRecipients,
        ];
    }

    public function permissionsOrDefault(): RoutinePermissionsData
    {
        return $this->permissions ?? new RoutinePermissionsData;
    }

    public function deliveryOrDefault(): RoutineDeliveryData
    {
        return $this->delivery ?? new RoutineDeliveryData;
    }
}
