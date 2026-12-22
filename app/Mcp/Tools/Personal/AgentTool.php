<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\ApiRuntime\Helpers\ApiRunLimits;
use App\Enums\AgentKind;
use Illuminate\Contracts\JsonSchema\JsonSchema;

/**
 * A tool on agents, with the same permissions as the agents page: anyone in the stack adds their
 * own, and a stack admin manages the shared ones.
 */
abstract class AgentTool extends PersonalTool
{
    /**
     * The `agent` argument.
     *
     * @return array<string, mixed>
     */
    protected function agentArgumentSchema(JsonSchema $schema): array
    {
        return ['agent' => $schema->string()->description('The agent id, from list_agents.')->required()];
    }

    /**
     * The fields of an agent.
     *
     * @return array<string, mixed>
     */
    protected function agentFieldsSchema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('Its name, which people tag it by. Unique in the workspace.'),
            'kind' => $schema->string()->enum(array_column(AgentKind::cases(), 'value'))->description('general: reads, searches the web, comments and plans, and never touches code. coding: changes the code and opens a pull request. code_review: reviews a pull request.'),
            'runtime' => $schema->string()->description('The id of the machine or place it runs on, from list_runtimes.'),
            'tool' => $schema->string()->description('The tool it runs with on that machine, such as claude, from list_runtimes. An API machine has the one tool api, for general agents only. Greptile has the one tool greptile, for code review agents only.'),
            'instructions' => $schema->string()->description('How it works and talks, always on. list_personality_presets has some to start from. Greptile gets the first 2,000 characters.'),
            'model' => $schema->string()->description('The model. Leave out for the tool\'s default, or on an API machine for its default_model in list_runtimes. On an API machine, a model of its provider, such as claude-sonnet-5-5, gpt-5.4, or on OpenRouter vendor/model. Ignored on Greptile, which picks its own.'),
            'avatar_emoji' => $schema->string()->description('One emoji as its picture.'),
            'run_cost_cap_usd' => $schema->number()->description('For an agent on an API machine: the most one run may cost, in US dollars, before it stops. Leave out for $'.number_format(ApiRunLimits::DEFAULT_COST_CAP_USD, 2).'.'),
            'plan_first' => $schema->boolean()->description('For a coding agent: when assigned to a task, it first plans it with you in the task\'s comments and writes code only once you start the work (start_agent_work). Off by default. Not on Cursor Cloud, which always works straight away.'),
        ];
    }
}
