<?php

namespace App\Actions\ApiRuntime\Helpers;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\McpServerTool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Throwable;

/**
 * One of kviqi's gateway tools, called in-process by a run on an API machine: the same tool, with
 * the same grant, modes and approvals, a machine's run calls over HTTP. Each call counts against
 * the run's limits and is recorded as a `tool.called` event. A refusal or a failure goes back to
 * the model as the tool's answer, as the HTTP gateway would send it; only a stop ends the run.
 */
class ApiRunTool implements Tool
{
    /**
     * @param  Closure(string, array<string, mixed>): void  $record  records a run event
     */
    public function __construct(
        private readonly McpServerTool $tool,
        private readonly ApiRunGuard $guard,
        private readonly Closure $record,
    ) {}

    public function name(): string
    {
        return $this->tool->name();
    }

    public function description(): Stringable|string
    {
        return $this->tool->description();
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->tool->schema($schema);
    }

    /**
     * @throws ApiRunStopped when the run must stop
     */
    public function handle(Request $request): Stringable|string
    {
        $this->guard->beforeToolCall();
        ($this->record)('tool.called', ['tool' => $this->name()]);

        try {
            return $this->tool->handle($request);
        } catch (ApiRunStopped $stopped) {
            throw $stopped;
        } catch (ValidationException $invalid) {
            return 'Error: '.implode(' ', Arr::flatten($invalid->errors()));
        } catch (AuthorizationException $refused) {
            return 'Error: '.$refused->getMessage();
        } catch (Throwable $failure) {
            report($failure);

            return 'Error: the tool failed. Try another way, or say what you could not do.';
        }
    }
}
