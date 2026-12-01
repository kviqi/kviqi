<?php

namespace App\Actions\User\Data;

use App\Enums\StackRole;
use App\Models\User;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Minimal user shape for nested embedding in other payloads.
 * Excludes sensitive fields (email, password, etc.).
 */
#[TypeScript]
class UserData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly ?StackRole $stack_role,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self(
            name: $user->name,
            stack_role: $user->stack_role,
        );
    }
}
