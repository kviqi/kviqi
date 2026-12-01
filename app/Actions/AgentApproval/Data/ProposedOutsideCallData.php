<?php

namespace App\Actions\AgentApproval\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A proposed call to an outside tool: the connection, the tool and the arguments, as JSON. */
#[TypeScript]
class ProposedOutsideCallData extends Data
{
    public function __construct(
        public readonly string $connection,
        public readonly string $tool,
        public readonly string $arguments,
    ) {}

    /**
     * @param  array<string, mixed>  $action
     */
    public static function fromStored(array $action): self
    {
        return new self(
            connection: (string) ($action['connection']['name'] ?? ''),
            tool: (string) ($action['tool'] ?? ''),
            arguments: (string) json_encode((object) ($action['arguments'] ?? []), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        );
    }
}
