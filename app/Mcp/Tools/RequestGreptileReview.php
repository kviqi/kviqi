<?php

namespace App\Mcp\Tools;

use App\Actions\AgentGateway\Helpers\RunGatewayContext;
use App\Actions\Greptile\Helpers\StartGreptileReview;
use App\Actions\Greptile\RequestGreptileReview as RequestGreptileReviewAction;
use App\Actions\PullRequest\Helpers\ResolveTaskPullRequest;
use App\Enums\GatewayTool;
use App\Enums\RoutinePermission;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::RequestGreptileReview->value)]
#[Description('Ask Greptile to review a task\'s GitHub pull request again, for example after pushing fixes. Greptile posts its review on the pull request, and the task shows its score and findings when it is done. Needs a Greptile key in the stack. A pull request can be sent at most once every '.(StartGreptileReview::COOLDOWN_SECONDS / 60).' minutes, and not while Greptile is still reviewing it.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(true)]
class RequestGreptileReview extends KviqiTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description('The task id.')->required(),
            'pull_request' => $schema->string()->description('Which of the task\'s pull requests: its number, its URL or its id. Leave it out when the task has one pull request.'),
        ];
    }

    /**
     * An agent may only send pull requests on tasks where its run acts straight away (its own
     * task and that task's subtasks, or its routine's scope with Comment set to Do it), since this has no approval card.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(Request $request, RequestGreptileReviewAction $requestGreptileReview, ResolveTaskPullRequest $resolveTaskPullRequest): ResponseFactory
    {
        $task = $this->requestedWritableTask($request);

        if ($this->access instanceof RunGatewayContext
            && $this->access->modeOn(GatewayTool::RequestGreptileReview, $task) !== RoutinePermission::DoIt) {
            throw new AuthorizationException('You can only ask Greptile to review pull requests on your own task or its subtasks.');
        }

        $pullRequest = $resolveTaskPullRequest->handle($task, $request->validate([
            'pull_request' => ['nullable', 'string', 'max:500'],
        ])['pull_request'] ?? null);

        return Response::structured($requestGreptileReview->handle($task, $pullRequest)->toArray());
    }
}
