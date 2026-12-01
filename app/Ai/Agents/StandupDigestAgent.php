<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

class StandupDigestAgent implements Agent, HasStructuredOutput
{
    use Promptable;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return <<<'PROMPT'
You are a standup assistant for a task-tracking workspace.
Summarize the user's work into a short list of pointers for their daily standup.
Each pointer is one concrete item: a status change, a task they moved, created, or commented on.
Keep titles under 8 words. Keep details to one short sentence.
Do not invent work that is not in the activity data.
Group related events on the same task into a single pointer when possible.
If activity is sparse, still produce useful pointers rather than filler.
PROMPT;
    }

    /**
     * Get the agent's structured output schema definition.
     *
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'pointers' => $schema->array()
                ->items(
                    $schema->object(fn ($schema): array => [
                        'title' => $schema->string()->required(),
                        'detail' => $schema->string()->required(),
                    ]),
                )
                ->required(),
        ];
    }
}
