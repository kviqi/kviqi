<?php

namespace App\Actions\Task\Data;

use App\Models\User;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TaskAssigneeData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly bool $is_agent,
        public readonly ?string $avatar_emoji,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self(
            name: $user->name,
            email: $user->email,
            is_agent: $user->isAgent(),
            avatar_emoji: $user->avatar_emoji,
        );
    }
}
