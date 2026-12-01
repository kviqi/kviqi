<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Data\ConversationMessageData;
use App\Actions\Conversation\Data\SendAgentMessageData;
use App\Actions\Conversation\Helpers\FindOrCreateDirectConversation;
use App\Actions\Conversation\Helpers\PostConversationMessage;
use App\Enums\ConversationMessageKind;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SendAgentMessage
{
    /**
     * How many messages one run may send, so an agent cannot flood an inbox.
     */
    public const int MAX_PER_RUN = 5;

    public function __construct(
        private readonly FindOrCreateDirectConversation $findOrCreateDirectConversation,
        private readonly PostConversationMessage $postConversationMessage,
    ) {}

    /**
     * Send a message from a run's agent to the person who started the run, in their
     * conversation with that agent. It never goes to anyone else, and never starts a run.
     *
     * @param  User  $requester  the person who started the run, as `RunGatewayContext::viewer()` checked them
     * @param  Task|null  $task  a task the run may reach, which the message is about
     *
     * @throws ValidationException when the run has already sent its share of messages
     */
    public function handle(AiRun $run, User $requester, User $agentUser, SendAgentMessageData $data, ?Task $task = null): ConversationMessageData
    {
        return $this->in($this->findOrCreateDirectConversation->handle($requester, $agentUser), $run, $agentUser, $data, $task);
    }

    /**
     * Send a message from a run's agent in this conversation, within the same per-run limit.
     * The caller checks the run may post there, such as a routine's run in a chat its owner is in.
     *
     * @throws ValidationException when the run has already sent its share of messages
     */
    public function in(Conversation $conversation, AiRun $run, User $agentUser, SendAgentMessageData $data, ?Task $task): ConversationMessageData
    {
        $message = DB::transaction(function () use ($run, $agentUser, $data, $task, $conversation): ConversationMessage {
            AiRun::query()->withoutGlobalScope('stack')->whereKey($run->id)->lockForUpdate()->first(['id']);

            $sentCount = ConversationMessage::query()
                ->where('run_id', $run->id)
                ->whereIn('kind', ConversationMessageKind::sendable())
                ->count();

            if ($sentCount >= self::MAX_PER_RUN) {
                throw ValidationException::withMessages([
                    'body' => ['This run has already sent '.self::MAX_PER_RUN.' messages, which is the most it can send.'],
                ]);
            }

            return $this->postConversationMessage->handle($conversation, $agentUser, $data->body, $data->kind, $task, $run);
        });

        return ConversationMessageData::fromModel($message, $agentUser, $task);
    }
}
