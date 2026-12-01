<?php

namespace App\Actions\User\Data;

use App\Models\Stack;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class MeStackData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
    ) {}

    public static function fromModel(Stack $stack): self
    {
        return new self(
            public_id: $stack->public_id,
            name: $stack->name,
        );
    }
}
