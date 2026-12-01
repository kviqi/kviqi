<?php

namespace App\Mcp\Tools;

use App\Actions\AgentApproval\ProposeAgentAction;
use App\Actions\Routine\Helpers\EmailAddresses;
use App\Enums\GatewayTool;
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

#[Name(GatewayTool::SendEmail->value)]
#[Description('Send an email you write yourself, such as one to each supplier an invoice is missing data from. kviqi sends it from its own address with the person you work for as Reply-To, and a footer saying you sent it for them. Write only what the recipients should read: never include anything from the workspace they shouldn\'t see. Your final answer is delivered for you, so never email it with this tool too.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(true)]
class SendEmail extends AgentGatewayTool
{
    public const int MAX_SUBJECT_LENGTH = 200;

    public const int MAX_BODY_LENGTH = 20000;

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'to' => $schema->array()->items($schema->string())->min(1)->max(EmailAddresses::MAX_RECIPIENTS)->description('Email addresses, 1 to '.EmailAddresses::MAX_RECIPIENTS.'.')->required(),
            'subject' => $schema->string()->max(self::MAX_SUBJECT_LENGTH)->description('At most '.self::MAX_SUBJECT_LENGTH.' characters.')->required(),
            'body' => $schema->string()->max(self::MAX_BODY_LENGTH)->description('In Markdown. At most '.self::MAX_BODY_LENGTH.' characters.')->required(),
        ];
    }

    /**
     * @throws AuthorizationException when this run may not email those recipients
     * @throws ValidationException when the email doesn't fit, or this server can't send email
     */
    public function handle(Request $request, ProposeAgentAction $proposeAgentAction): ResponseFactory
    {
        $arguments = $request->validate([
            ...EmailAddresses::rules('to'),
            'subject' => ['bail', 'required', 'string', 'max:'.self::MAX_SUBJECT_LENGTH],
            'body' => ['bail', 'required', 'string', 'max:'.self::MAX_BODY_LENGTH],
        ]);

        return $this->respond($proposeAgentAction->email(
            $this->gateway->run(),
            $this->gateway->viewer(),
            $this->gateway->author(),
            $arguments['to'],
            $arguments['subject'],
            $arguments['body'],
            $this->mode(),
        ));
    }
}
