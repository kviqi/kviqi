<?php

namespace App\Actions\AgentConnection\Helpers;

use App\Models\AiConnectionTool;
use App\Models\AiRun;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Makes an approved call to an outside tool, exactly as the agent proposed it: only while the
 * tool is still on and its connection still granted to the run's agent or the runtime it ran on
 * (`GrantedConnectionTools`).
 */
class CallOutsideTool
{
    /** How much of the answer is kept, for the approval and the follow-up run. */
    public const int MAX_ANSWER_LENGTH = 4000;

    public function __construct(
        private readonly GrantedConnectionTools $grantedConnectionTools,
        private readonly McpConnectionClient $client,
        private readonly ConnectionCredentials $credentials,
    ) {}

    /**
     * @param  array<string, mixed>  $action  as `ProposeAgentAction::outsideTool()` stores it
     * @return string what was done, with the tool's answer
     *
     * @throws AuthorizationException when the agent may no longer use the tool
     * @throws ValidationException when the tool answered with an error or couldn't be reached
     */
    public function handle(AiRun $run, array $action): string
    {
        $tool = $this->grantedConnectionTools->forRun($run, $run->runtime_id)->first(fn (AiConnectionTool $tool): bool => $tool->connection_id === (int) ($action['connection']['id'] ?? 0)
            && $tool->name === ($action['tool'] ?? null));

        if ($tool === null) {
            throw new AuthorizationException('The agent may no longer use that tool.');
        }

        $answer = $this->client->answer($tool, (array) ($action['arguments'] ?? []), $this->credentials->token($tool->connection));
        $text = Str::limit($answer->text, self::MAX_ANSWER_LENGTH);

        if ($answer->isError) {
            throw ValidationException::withMessages(['approval' => [$text]]);
        }

        return "Called {$tool->name} on {$tool->connection->name}. It answered: {$text}";
    }
}
