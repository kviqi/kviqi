<?php

namespace App\Actions\AgentConnection\Data;

use SensitiveParameter;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An outside MCP server as a stack admin adds or changes it. An empty `token` keeps the one
 * saved, unless `clear_token` removes it. `oauth`, when adding, signs in with OAuth instead of
 * a token.
 */
#[TypeScript]
class SaveConnectionData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly string $url,
        #[SensitiveParameter]
        public readonly ?string $token = null,
        public readonly bool $clear_token = false,
        public readonly bool $oauth = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'url' => ['required', 'string', 'max:2048', 'url:https'],
            'token' => ['nullable', 'string', 'max:4096'],
            'clear_token' => ['boolean'],
            'oauth' => ['boolean'],
        ];
    }
}
