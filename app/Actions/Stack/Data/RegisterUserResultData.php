<?php

namespace App\Actions\Stack\Data;

use App\Actions\User\Data\UserData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RegisterUserResultData extends Data
{
    public function __construct(
        public readonly string $token,
        public readonly UserData $user,
    ) {}
}
