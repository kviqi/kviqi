<?php

namespace App\Actions\AgentConnection\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Who a connection is granted to or revoked from: one agent, or one runtime. */
#[TypeScript]
class ConnectionGrantData extends Data
{
    public function __construct(
        public readonly ?string $agent = null,
        public readonly ?string $runtime = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'agent' => ['nullable', 'string', 'max:32', 'required_without:runtime', 'prohibits:runtime'],
            'runtime' => ['nullable', 'string', 'max:32', 'required_without:agent'],
        ];
    }
}
