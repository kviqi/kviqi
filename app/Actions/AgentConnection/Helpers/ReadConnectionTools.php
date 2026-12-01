<?php

namespace App\Actions\AgentConnection\Helpers;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Client\Primitives\Tool;
use SensitiveParameter;
use Throwable;

/**
 * Reads the tools of a server about to be saved, so a connection is only kept when kviqi can
 * reach it with its token.
 */
class ReadConnectionTools
{
    public function __construct(
        private readonly McpConnectionClient $client,
    ) {}

    /**
     * @return array<int, Tool>
     *
     * @throws ValidationException when the address isn't allowed or the server can't be read
     */
    public function handle(string $url, #[SensitiveParameter] ?string $token): array
    {
        try {
            return $this->client->listTools($url, $token);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw ValidationException::withMessages([
                'url' => ['kviqi couldn\'t read the server\'s tools: '.self::reason($exception)],
            ]);
        }
    }

    /**
     * A short reason the server couldn't be used, safe to show and store.
     */
    public static function reason(Throwable $exception): string
    {
        return Str::limit(trim($exception->getMessage()) ?: class_basename($exception), 300);
    }
}
