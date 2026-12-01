<?php

namespace App\Mcp\Tools;

use App\Actions\AgentApproval\Data\AgentActionResultData;
use App\Actions\AgentApproval\ProposeAgentAction;
use App\Actions\Conversation\Data\SendAgentMessageData;
use App\Actions\Conversation\Helpers\ResolveMessageRecipient;
use App\Actions\Conversation\SendAgentMessage;
use App\Enums\AgentActionOutcome;
use App\Enums\ConversationMessageKind;
use App\Enums\GatewayTool;
use App\Enums\RoutinePermission;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::SendMessage->value)]
#[Description('Send a message to the person who started this run, in their kviqi inbox. The inbox is how you reach them. Use kind "question" to ask them something: end your run normally, and their reply starts a new run that sees the conversation. At most '.SendAgentMessage::MAX_PER_RUN.' messages per run.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class SendMessage extends AgentGatewayTool
{
    /**
     * A run with its own grant may also post in a chat its person is in, or message someone else in the stack.
     */
    protected function summary(): string
    {
        return $this->gateway->hasOwnGrant()
            ? parent::summary().' Give conversation to post in a chat or channel they are in instead, or person (an email) to message someone else in the workspace. Messages to the person you work for always go straight away.'
            : parent::summary();
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'body' => $schema->string()->max(SendAgentMessageData::MAX_BODY_LENGTH)->description('The message, in Markdown. At most '.SendAgentMessageData::MAX_BODY_LENGTH.' characters.')->required(),
            'kind' => $schema->string()->enum(array_column(ConversationMessageKind::sendable(), 'value'))->description('"question" when you need an answer. Defaults to "message".'),
            'task' => $schema->string()->description('The id of a task the message is about.'),
            ...($this->gateway->hasOwnGrant() ? [
                'conversation' => $schema->string()->description('The id of a chat or channel the person you work for is in, to post there instead.'),
                'person' => $schema->string()->description('The email of a person in the workspace, to message them instead.'),
            ] : []),
        ];
    }

    /**
     * @throws AuthorizationException when the run may no longer send messages, or the recipient is out of reach
     */
    public function handle(Request $request, SendAgentMessage $sendAgentMessage, ProposeAgentAction $proposeAgentAction, ResolveMessageRecipient $resolveMessageRecipient): ResponseFactory
    {
        $data = SendAgentMessageData::validateAndCreate(array_filter([
            'body' => $request->get('body'),
            'kind' => $request->get('kind'),
            'task' => $request->get('task'),
        ], fn (mixed $value): bool => $value !== null));

        if ($this->mode() === RoutinePermission::Off) {
            throw new AuthorizationException('This run may not do that.');
        }

        $run = $this->gateway->run();
        $requester = $this->gateway->viewer();
        $agentUser = $this->gateway->author();
        $to = null;

        if ($this->gateway->hasOwnGrant()) {
            $arguments = $request->validate([
                'conversation' => ['nullable', 'string', 'max:32', 'prohibits:person'],
                'person' => ['nullable', 'string', 'email', 'max:255'],
            ]);
            $to = $resolveMessageRecipient->named($requester, $agentUser, $arguments['conversation'] ?? null, $arguments['person'] ?? null);
        }

        if ($to !== null) {
            return $this->respond($proposeAgentAction->message($run, $requester, $agentUser, $to, $data->body, $this->mode()));
        }

        $sendAgentMessage->handle($run, $requester, $agentUser, $data, $this->optionalTask($data->task));

        return $this->respond(new AgentActionResultData(
            status: AgentActionOutcome::Done,
            approval_id: null,
            result: 'Sent to '.$requester->name.'\'s inbox',
        ));
    }
}
