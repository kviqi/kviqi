<?php

namespace App\Actions\Stack\Data;

use App\Enums\StackRole;
use App\Models\User;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class StackUserData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly StackRole $stack_role,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self(
            name: $user->name,
            email: $user->email,
            stack_role: $user->stack_role,
        );
    }
}
