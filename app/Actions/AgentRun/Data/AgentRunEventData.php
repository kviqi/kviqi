<?php

namespace App\Actions\AgentRun\Data;

use App\Models\AiRunEvent;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class AgentRunEventData extends Data
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly int $seq,
        public readonly string $type,
        public readonly array $payload,
        public readonly ?string $created_at,
    ) {}

    public static function fromModel(AiRunEvent $event): self
    {
        return new self(
            seq: $event->seq,
            type: $event->type,
            payload: $event->payload,
            created_at: $event->created_at?->toIso8601String(),
        );
    }
}
