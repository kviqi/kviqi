<?php

namespace App\Actions\AgentConnection\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The stack's agents and runtimes a connection can be granted to. */
#[TypeScript]
class ConnectionGranteesData extends Data
{
    /**
     * @param  array<int, ConnectionGranteeData>  $agents
     * @param  array<int, ConnectionGranteeData>  $runtimes
     */
    public function __construct(
        #[DataCollectionOf(ConnectionGranteeData::class)]
        public readonly array $agents,
        #[DataCollectionOf(ConnectionGranteeData::class)]
        public readonly array $runtimes,
    ) {}
}
