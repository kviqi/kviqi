<?php

namespace App\Actions\Team\Data;

use App\Models\Team;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TeamData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $name,
    ) {}

    public static function fromModel(Team $team): self
    {
        return new self(
            key: $team->key,
            name: $team->name,
        );
    }
}
