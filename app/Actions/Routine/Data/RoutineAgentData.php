<?php

namespace App\Actions\Routine\Data;

use App\Models\AiAgent;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agent a routine runs, as the routine shows it.
 */
#[TypeScript]
class RoutineAgentData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly ?string $avatar_emoji,
        public readonly bool $is_deleted,
    ) {}

    /**
     * Reads the loaded `user`.
     */
    public static function fromModel(AiAgent $agent): self
    {
        return new self(
            public_id: $agent->public_id,
            name: $agent->name,
            avatar_emoji: $agent->user?->avatar_emoji,
            is_deleted: $agent->trashed(),
        );
    }
}
