<?php

namespace App\Actions\Routine\Data;

use App\Enums\RoutineAction;
use App\Enums\RoutinePermission;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a routine's runs may do besides reading, per action: `off` (the run doesn't get the
 * tool), `ask_first` (it becomes an approval card for the owner) or `do_it` (done straight away).
 * Every action starts as `off`.
 */
#[TypeScript]
class RoutinePermissionsData extends Data
{
    public function __construct(
        public readonly RoutinePermission $comment = RoutinePermission::Off,
        public readonly RoutinePermission $tasks = RoutinePermission::Off,
        public readonly RoutinePermission $statuses = RoutinePermission::Off,
        public readonly RoutinePermission $chat = RoutinePermission::Off,
        public readonly RoutinePermission $email = RoutinePermission::Off,
        public readonly RoutinePermission $files = RoutinePermission::Off,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return collect(RoutineAction::cases())
            ->mapWithKeys(fn (RoutineAction $action): array => [$action->value => ['sometimes', Rule::enum(RoutinePermission::class)]])
            ->all();
    }

    public function for(RoutineAction $action): RoutinePermission
    {
        return match ($action) {
            RoutineAction::Comment => $this->comment,
            RoutineAction::Tasks => $this->tasks,
            RoutineAction::Statuses => $this->statuses,
            RoutineAction::Chat => $this->chat,
            RoutineAction::Email => $this->email,
            RoutineAction::Files => $this->files,
        };
    }

    /**
     * Whether a routine with these permissions may email anyone straight away: Email is Do it
     * and it has no allowed recipients. Approval cards warn about it.
     *
     * @param  list<string>|null  $allowedRecipients
     */
    public function emailsAnyone(?array $allowedRecipients): bool
    {
        return $this->email === RoutinePermission::DoIt && $allowedRecipients === null;
    }

    /**
     * Every action with its permission, as a routine stores them.
     *
     * @return array<string, string>
     */
    public function toStored(): array
    {
        return collect(RoutineAction::cases())
            ->mapWithKeys(fn (RoutineAction $action): array => [$action->value => $this->for($action)->value])
            ->all();
    }

    /**
     * The permissions as a routine stored them; a missing or unknown one is off.
     *
     * @param  array<string, mixed>  $stored
     */
    public static function fromStored(array $stored): self
    {
        $permission = fn (RoutineAction $action): RoutinePermission => RoutinePermission::tryFrom((string) ($stored[$action->value] ?? '')) ?? RoutinePermission::Off;

        return new self(
            comment: $permission(RoutineAction::Comment),
            tasks: $permission(RoutineAction::Tasks),
            statuses: $permission(RoutineAction::Statuses),
            chat: $permission(RoutineAction::Chat),
            email: $permission(RoutineAction::Email),
            files: $permission(RoutineAction::Files),
        );
    }
}
