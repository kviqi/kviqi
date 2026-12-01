<?php

namespace App\Actions\Stack\Data;

use App\Enums\StackRole;
use App\Models\StackInvite;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class StackInviteData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $email,
        public readonly StackRole $stack_role,
        public readonly StackData $stack,
        public readonly string $invited_by_name,
        public readonly string $expires_at,
        public readonly ?string $accepted_at,
    ) {}

    public static function fromModel(StackInvite $invite): self
    {
        $invite->loadMissing(['stack', 'inviter']);

        return new self(
            id: $invite->id,
            email: $invite->email,
            stack_role: $invite->stack_role,
            stack: StackData::fromModel($invite->stack),
            invited_by_name: $invite->inviter->name,
            expires_at: $invite->expires_at->toIso8601String(),
            accepted_at: $invite->accepted_at?->toIso8601String(),
        );
    }
}
