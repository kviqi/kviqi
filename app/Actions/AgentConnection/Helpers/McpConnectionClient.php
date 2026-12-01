<?php

namespace App\Actions\AgentConnection\Helpers;

use App\Actions\AgentConnection\Data\ConnectionAnswer;
use App\Models\AiConnectionTool;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Client;
use Laravel\Mcp\Client\Primitives\Tool;
use Laravel\Mcp\Client\Schema\ToolResult;
use Laravel\Mcp\WebClient;
use SensitiveParameter;
use Throwable;

/**
 * Talks to an outside MCP server over HTTP with laravel/mcp's client: reads its tools and calls
 * one. Every call is its own short session, so no token or session lives between requests, and
 * every call first checks the address is one kviqi may reach.
 */
class McpConnectionClient
{
    public function __construct(
        private readonly EnsureConnectionUrlAllowed $ensureUrlAllowed,
    ) {}

    /** How long kviqi waits for an outside server, in seconds. */
    public const float TIMEOUT_SECONDS = 30;

    /**
     * The server's tools.
     *
     * @return array<int, Tool>
     */
    public function listTools(string $url, #[SensitiveParameter] ?string $token): array
    {
        $client = $this->client($url, $token);

        try {
            return $client->tools()->values()->all();
        } finally {
            $client->disconnect();
        }
    }

    /**
     * Call one of a connection's tools for an agent, with the token `ConnectionCredentials` gives,
     * and say what it answered: the one place the
     * gateway (`ConnectionTool`) and an approved call (`CallOutsideTool`) turn an answer into text.
     *
     * @param  array<string, mixed>  $arguments
     */
    public function answer(AiConnectionTool $tool, array $arguments, #[SensitiveParameter] ?string $token): ConnectionAnswer
    {
        $connection = $tool->connection;

        try {
            $result = $this->callTool($connection->url, $token, $tool->name, $arguments);
        } catch (Throwable $exception) {
            return new ConnectionAnswer("{$connection->name} couldn't be reached: ".ReadConnectionTools::reason($exception), isError: true);
        }

        $text = $result->text();

        if ($result->isError) {
            return new ConnectionAnswer($text !== '' ? $text : "{$connection->name} answered with an error.", isError: true);
        }

        return new ConnectionAnswer(
            $result->structuredContent !== null ? (string) json_encode($result->structuredContent) : ($text !== '' ? $text : (string) json_encode($result->content)),
            isError: false,
            structured: $result->structuredContent,
        );
    }

    /**
     * Call one of the server's tools.
     *
     * @param  array<string, mixed>  $arguments
     */
    public function callTool(string $url, #[SensitiveParameter] ?string $token, string $tool, array $arguments): ToolResult
    {
        $client = $this->client($url, $token);

        try {
            return $client->callTool($tool, $arguments);
        } finally {
            $client->disconnect();
        }
    }

    /**
     * @throws ValidationException when the address isn't one kviqi may reach
     */
    private function client(string $url, #[SensitiveParameter] ?string $token): WebClient
    {
        $this->ensureUrlAllowed->handle($url);
        $client = Client::web($url)->withoutCache()->withTimeout(self::TIMEOUT_SECONDS);

        return filled($token) ? $client->withToken($token) : $client;
    }
}
