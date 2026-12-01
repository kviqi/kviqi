<?php

namespace App\Mcp\Tools;

use App\Actions\AgentApproval\Data\AgentActionResultData;
use App\Actions\AgentQuestion\AskOnTask as AskOnTaskAction;
use App\Actions\AgentQuestion\Data\AskOnTaskData;
use App\Enums\AgentActionOutcome;
use App\Enums\GatewayTool;
use App\Enums\RoutinePermission;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::AskOnTask->value)]
#[Description('Ask the person who started your run a question on your task, when something important is unclear and a wrong guess would waste the work. It is posted as a comment on the task, marked as a question. Put all your questions in one message: you can ask once per run. Then end your run straight away, with the files as you found them; you are started again when they answer in the question\'s thread.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class AskOnTask extends AgentGatewayTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'question' => $schema->string()->max(AskOnTaskData::MAX_QUESTION_LENGTH)->description('Your questions, in Markdown. At most '.AskOnTaskData::MAX_QUESTION_LENGTH.' characters.')->required(),
        ];
    }

    /**
     * @throws AuthorizationException when this run may not ask, or no longer reaches its task
     * @throws ValidationException when the question doesn't fit, or the run has already asked
     */
    public function handle(Request $request, AskOnTaskAction $askOnTask): ResponseFactory
    {
        $run = $this->gateway->run();

        if ($this->mode() === RoutinePermission::Off) {
            throw new AuthorizationException('This run may not ask on a task.');
        }

        $data = AskOnTaskData::validateAndCreate(['question' => $request->get('question')]);
        $askOnTask->handle($run, $this->gateway->viewer(), $this->gateway->author(), $this->gateway->runTask(), $data);

        return $this->respond(new AgentActionResultData(
            status: AgentActionOutcome::Done,
            approval_id: null,
            result: 'Asked. End your run now without changing any files; you\'ll be started again when they answer.',
        ));
    }
}
