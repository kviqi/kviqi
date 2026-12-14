<?php

namespace App\Actions\Stack\Data;

use App\Enums\StackRole;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class InviteStackUserData extends Data
{
    public function __construct(
        public readonly string $email,
        public readonly StackRole $stack_role = StackRole::Member,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'email' => ['bail', 'required', 'string', 'email', 'max:255'],
            'stack_role' => ['sometimes', 'string', Rule::enum(StackRole::class)],
        ];
    }
}
