<?php

namespace App\Actions\User\Data;

use App\Enums\StackRole;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class MeData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly ?StackRole $stack_role,
        public readonly bool $is_admin,
        public readonly ?string $email_verified_at,
        public readonly bool $has_stack,
        public readonly ?MeStackData $stack,
        public readonly bool $two_factor_enabled,
    ) {}
}
