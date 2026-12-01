<?php

namespace App\Actions\Stack\Data;

use Illuminate\Validation\Rules\Password;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RegisterStackData extends Data
{
    public function __construct(
        public readonly string $stack_name,
        public readonly string $name,
        public readonly string $email,
        public readonly string $password,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'stack_name' => ['bail', 'required', 'string', 'max:255'],
            'name' => ['bail', 'required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['bail', 'required', 'string', 'min:8', Password::default()],
        ];
    }
}
