<?php

namespace App\Actions\Stack\Data;

use App\Actions\Container\Data\ContainerData;
use App\Actions\User\Data\UserData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RegisterStackResultData extends Data
{
    public function __construct(
        public readonly string $token,
        public readonly UserData $user,
        public readonly StackData $stack,
        public readonly ContainerData $default_container,
    ) {}
}
