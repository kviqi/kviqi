<?php

namespace App\Actions\Stack\Data;

use App\Models\Stack;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class StackData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly string $created_at,
    ) {}

    public static function fromModel(Stack $stack): self
    {
        return new self(
            public_id: $stack->public_id,
            name: $stack->name,
            created_at: $stack->created_at->toIso8601String(),
        );
    }
}
