<?php

namespace App\Actions\Routine\Data;

use App\Actions\Routine\Helpers\EmailAddresses;
use App\Enums\RoutineDeliveryKind;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a routine's answer goes: `inbox` (the owner's conversation with the agent), `channel`
 * with `conversation`, the id of a chat or channel the owner is in, or `task` with `task`, the
 * id of a task the owner can see, inside the routine's scope when it has one, or `email` with
 * `addresses`, 1 to 20 email addresses the answer is sent to (it is in the owner's inbox too).
 */
#[TypeScript]
class RoutineDeliveryData extends Data
{
    /**
     * @param  list<string>|null  $addresses  for `email`: who the answer is emailed to
     */
    public function __construct(
        public readonly RoutineDeliveryKind $kind = RoutineDeliveryKind::Inbox,
        public readonly ?string $conversation = null,
        public readonly ?string $task = null,
        public readonly ?array $addresses = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        $payload = is_array($context?->payload) ? $context->payload : [];
        $kind = RoutineDeliveryKind::tryFrom((string) ($payload['kind'] ?? ''));

        return [
            'kind' => ['bail', 'required', Rule::enum(RoutineDeliveryKind::class)],
            'conversation' => $kind === RoutineDeliveryKind::Channel ? ['bail', 'required', 'string', 'max:32'] : ['nullable', 'string', 'max:32'],
            'task' => $kind === RoutineDeliveryKind::Task ? ['bail', 'required', 'string', 'max:32'] : ['nullable', 'string', 'max:32'],
            ...EmailAddresses::rules('addresses', $kind === RoutineDeliveryKind::Email ? ['bail', 'required'] : ['nullable']),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'conversation.required' => 'Delivering to the chat needs the id of a chat or channel you are in.',
            'task.required' => 'Delivering to a task needs the id of the task.',
            'addresses.required' => 'Delivering by email needs at least one email address.',
            'addresses.max' => 'Deliver by email to at most '.EmailAddresses::MAX_RECIPIENTS.' addresses.',
            'addresses.*.email' => 'That is not an email address.',
        ];
    }

    /**
     * Only the field its kind uses, as a routine stores it.
     *
     * @return array{kind: string, conversation: string|null, task: string|null, addresses: list<string>|null}
     */
    public function toStored(): array
    {
        return [
            'kind' => $this->kind->value,
            'conversation' => $this->kind === RoutineDeliveryKind::Channel ? $this->conversation : null,
            'task' => $this->kind === RoutineDeliveryKind::Task ? $this->task : null,
            'addresses' => $this->kind === RoutineDeliveryKind::Email
                ? EmailAddresses::normalize($this->addresses ?? [])
                : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $stored
     */
    public static function fromStored(array $stored): self
    {
        return new self(
            kind: RoutineDeliveryKind::tryFrom((string) ($stored['kind'] ?? '')) ?? RoutineDeliveryKind::Inbox,
            conversation: isset($stored['conversation']) ? (string) $stored['conversation'] : null,
            task: isset($stored['task']) ? (string) $stored['task'] : null,
            addresses: isset($stored['addresses']) ? array_values(array_map('strval', (array) $stored['addresses'])) : null,
        );
    }
}
