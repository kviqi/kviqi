<?php

use App\Actions\Agent\CreateAgent;
use App\Actions\Agent\Data\CreateAgentData;
use App\Actions\AgentRun\CancelAgentRun;
use App\Actions\ApiRuntime\AddApiRuntime;
use App\Actions\ApiRuntime\Data\AddApiRuntimeData;
use App\Actions\ApiRuntime\Helpers\ApiRunCost;
use App\Actions\ApiRuntime\Helpers\ApiRunGuard;
use App\Actions\ApiRuntime\Helpers\ApiRunLimits;
use App\Actions\ApiRuntime\Helpers\ApiRunStopped;
use App\Actions\ApiRuntime\Helpers\MeteredTextGateway;
use App\Ai\Agents\ApiRunAgent;
use App\Enums\AgentKind;
use App\Enums\AgentRunStatus;
use App\Enums\AiProvider;
use App\Enums\RuntimeKind;
use App\Jobs\RunApiAgentJob;
use App\Models\AiConnection;
use App\Models\AiConnectionGrant;
use App\Models\AiConnectionTool;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\TaskComment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Ai;
use Laravel\Ai\Gateway\FakeTextGateway;
use Laravel\Ai\Gateway\StepContext;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Responses\Data\Usage;
use Laravel\Ai\Responses\TextResponse;

describe('adding an API machine', function (): void {
    it('adds a runtime kviqi runs agents on, with the key encrypted, its provider and default model', function (): void {
        $machine = apiMachineFixture()['machine'];

        expect($machine->kind)->toBe(RuntimeKind::Api)
            ->and($machine->name)->toBe('OpenRouter API')
            ->and($machine->provider_key)->toBe('sk-or-secret')
            ->and(DB::table('ai_runtimes')->where('id', $machine->id)->value('provider_key'))->not->toBe('sk-or-secret')
            ->and($machine->apiProvider())->toBe(AiProvider::OpenRouter)
            ->and($machine->defaultModel())->toBe('anthropic/claude-sonnet-5.5')
            ->and($machine->hasTool(AddApiRuntime::TOOL))->toBeTrue()
            ->and($machine->isOnline())->toBeTrue();
        Http::assertSent(fn ($request): bool => $request->url() === 'https://openrouter.ai/api/v1/key' && $request->hasHeader('Authorization', 'Bearer sk-or-secret'));
    });

    it('refuses a key the provider doesn\'t accept', function (): void {
        Http::fake(['api.anthropic.com/v1/models' => Http::response(['error' => ['message' => 'invalid x-api-key']], 401)]);
        $fixture = taskFixture();

        expectValidationError(fn () => app(AddApiRuntime::class)->handle($fixture['user'], AddApiRuntimeData::from([
            'provider' => AiProvider::Anthropic->value,
            'api_key' => 'nope',
        ])), 'api_key');
    });

    it('takes only OpenAI, OpenRouter and Anthropic', function (): void {
        expectValidationError(fn () => AddApiRuntimeData::validateAndCreate([
            'provider' => AiProvider::Gemini->value,
            'api_key' => 'key',
        ]), 'provider');
    });

    it('runs only general agents', function (): void {
        $fixture = apiMachineFixture();
        $data = fn (AgentKind $kind) => CreateAgentData::validateAndCreate([
            'name' => 'Shipping '.$kind->value,
            'kind' => $kind->value,
            'runtime_public_id' => $fixture['machine']->public_id,
            'tool' => AddApiRuntime::TOOL,
            'run_cost_cap_usd' => 0.5,
        ]);

        $agent = app(CreateAgent::class)->handle($fixture['user'], $data(AgentKind::General));

        expect($agent->kind)->toBe(AgentKind::General)
            ->and($agent->run_cost_cap_usd)->toBe(0.5);
        expectValidationError(fn () => app(CreateAgent::class)->handle($fixture['user'], $data(AgentKind::Coding)), 'kind');
    });
});

describe('a run on an API machine', function (): void {
    it('is queued on the agents queue', function (): void {
        $fixture = apiMachineFixture();
        Queue::fake();

        $run = startCodingRun($fixture);

        Queue::assertPushedOn('agents', RunApiAgentJob::class, fn (RunApiAgentJob $job): bool => $job->runId === $run->id);
    });

    it('answers with the machine\'s model, calling kviqi tools in-process, and posts the answer on the task', function (): void {
        $fixture = apiMachineFixture();
        ApiRunAgent::fake([
            new ToolCall('call-1', 'get_task', ['task' => $fixture['task']->public_id]),
            'The login page needs a new form.',
        ]);

        $run = runOnApiMachine($fixture);

        expect($run->status)->toBe(AgentRunStatus::Succeeded)
            ->and($run->summary)->toBe('The login page needs a new form.')
            ->and($run->usage['tool_calls'])->toBe(1)
            ->and($run->usage['model'])->toBe('anthropic/claude-sonnet-5.5')
            ->and($run->events()->orderBy('seq')->pluck('type')->all())->toBe(['run.started', 'tool.called', 'run.completed'])
            ->and($run->events()->where('type', 'tool.called')->value('payload'))->toBe(['tool' => 'get_task'])
            ->and(TaskComment::query()->where('task_id', $fixture['task']->id)->where('user_id', $fixture['agent']->user_id)->value('body'))->toBe('The login page needs a new form.');
        ApiRunAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, 'Request: Fix the login page'));
    });

    it('calls the tools of a connection granted to the agent, in-process, with the connection\'s token', function (): void {
        $fixture = apiMachineFixture();
        $server = fakeMcpConnectionServer();
        config(['services.mcp_connections.allow_private_addresses' => true]);
        $connection = AiConnection::factory()->create(['stack_id' => $fixture['stack']->id, 'slug' => 'shipping', 'name' => 'Shipping', 'token' => 'ship-secret']);
        AiConnectionTool::factory()->create(['connection_id' => $connection->id, 'name' => 'search_orders']);
        AiConnectionGrant::query()->create(['connection_id' => $connection->id, 'agent_id' => $fixture['agent']->id]);
        ApiRunAgent::fake([new ToolCall('call-1', 'shipping__search_orders', ['id' => 'A-1']), 'Order A-1 is on its way.']);

        $run = runOnApiMachine($fixture);

        expect($run->status)->toBe(AgentRunStatus::Succeeded)
            ->and($run->events()->where('type', 'tool.called')->value('payload'))->toBe(['tool' => 'shipping__search_orders'])
            ->and($server->calls)->toBe([['url' => $connection->url, 'token' => 'ship-secret', 'tool' => 'search_orders', 'arguments' => ['id' => 'A-1']]]);
    });

    it('uses the agent\'s own model over the machine\'s', function (): void {
        $fixture = apiMachineFixture();
        $fixture['agent']->update(['model' => 'openai/gpt-5.4']);
        ApiRunAgent::fake(['Done.']);

        expect(runOnApiMachine($fixture)->usage['model'])->toBe('openai/gpt-5.4');
    });

    it('stops after the most tool calls a run may make, and says so', function (): void {
        $fixture = apiMachineFixture();
        ApiRunAgent::fake(array_fill(0, ApiRunLimits::MAX_TOOL_CALLS + 1, new ToolCall('call', 'get_task', ['task' => $fixture['task']->public_id])));

        $run = runOnApiMachine($fixture);

        expect($run->status)->toBe(AgentRunStatus::Failed)
            ->and($run->error_code)->toBe('tool_limit')
            ->and($run->usage['tool_calls'])->toBe(ApiRunLimits::MAX_TOOL_CALLS + 1)
            ->and($run->events()->where('type', 'tool.called')->count())->toBe(ApiRunLimits::MAX_TOOL_CALLS);
    });

    it('stops when it is cancelled, without reporting over the cancel', function (): void {
        $fixture = apiMachineFixture();
        ApiRunAgent::fake(function () use ($fixture): ToolCall {
            $run = AiRun::query()->where('agent_id', $fixture['agent']->id)->sole();
            app(CancelAgentRun::class)->handle($run);

            return new ToolCall('call', 'get_task', ['task' => $fixture['task']->public_id]);
        });

        $run = runOnApiMachine($fixture);

        expect($run->status)->toBe(AgentRunStatus::Cancelled)
            ->and($run->events()->where('type', 'tool.called')->exists())->toBeFalse();
    });

    it('fails with what went wrong when the provider fails', function (): void {
        $fixture = apiMachineFixture();
        ApiRunAgent::fake(fn () => throw new RuntimeException('Rate limited.'));

        $run = runOnApiMachine($fixture);

        expect($run->status)->toBe(AgentRunStatus::Failed)
            ->and($run->error_code)->toBe('api_failed')
            ->and($run->events()->where('type', 'run.failed')->value('payload')['message'])->toBe('The run failed: Rate limited.');
    });

    it('never puts the machine\'s key in its events or what it reports', function (): void {
        $fixture = apiMachineFixture();
        ApiRunAgent::fake([new ToolCall('call-1', 'get_task', ['task' => $fixture['task']->public_id]), 'Done.']);

        $run = runOnApiMachine($fixture);

        expect(json_encode([$run->events()->pluck('payload')->all(), $run->usage, $run->summary]))->not->toContain('sk-or-secret')
            ->and(config('ai.providers.kviqi-run-'.$run->public_id))->toBeNull();
    });
});

describe('a run\'s limits', function (): void {
    /**
     * A guard for a fresh attempt of a run in the fixture.
     */
    function apiRunGuard(string $model = 'claude-sonnet-5-5', float $cap = 2.0): ApiRunGuard
    {
        $fixture = apiMachineFixture();
        Queue::fake();
        $attempt = AiRunAttempt::factory()->forRun(startCodingRun($fixture))->create();

        return new ApiRunGuard($attempt, app(ApiRunCost::class), $model, $cap);
    }

    it('stops before a step once the run reached its cost cap', function (): void {
        $guard = apiRunGuard(cap: 2.0);
        $guard->beforeStep();

        $guard->afterStep(new Usage(promptTokens: 1_000_000));

        expect(fn () => $guard->beforeStep())->toThrow(ApiRunStopped::class, 'Stopped at its cost cap of $2.00.')
            ->and($guard->report()['total_cost_usd'])->toBe(2.0);
    });

    it('counts a model without a price at the unknown price, and records no cost for it', function (): void {
        $guard = apiRunGuard(model: 'some/new-model', cap: 1.0);

        $guard->afterStep(new Usage(completionTokens: 20_000));

        expect(fn () => $guard->beforeStep())->toThrow(ApiRunStopped::class)
            ->and($guard->report())->not->toHaveKey('total_cost_usd');
    });

    it('stops before a step once the run took its time', function (): void {
        $guard = apiRunGuard();

        $this->travel(ApiRunLimits::MAX_SECONDS + 1)->seconds();

        expect(fn () => $guard->beforeStep())->toThrow(ApiRunStopped::class, 'Stopped after 10 minutes, the most a run may take.');
    });

    it('checks the run before each step the model takes and adds up what the step used', function (): void {
        $guard = apiRunGuard();
        $gateway = new MeteredTextGateway(new FakeTextGateway([new TextResponse('Hi.', new Usage(promptTokens: 1_000), new Meta('openrouter', 'claude-sonnet-5-5'))]), $guard);
        $step = fn () => $gateway->generateTextStep(Ai::textProvider('openrouter'), 'claude-sonnet-5-5', null, [], [], null, null, null, new StepContext(stepNumber: 0, isFinalStep: false));

        expect($step()->text)->toBe('Hi.')
            ->and($guard->usage->promptTokens)->toBe(1_000);

        $this->travel(ApiRunLimits::MAX_SECONDS + 1)->seconds();
        expect($step)->toThrow(ApiRunStopped::class);
    });

    it('prices an OpenRouter model by its name without the vendor', function (): void {
        expect(app(ApiRunCost::class)->of('anthropic/claude-opus-5.5', new Usage(promptTokens: 1_000_000, completionTokens: 100_000)))->toBe(6.0);
    });
});
