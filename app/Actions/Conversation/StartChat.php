<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Data\RenameChatData;
use App\Actions\Conversation\Data\ReplyToConversationData;
use App\Actions\Conversation\Data\StartChatData;
use App\Actions\Conversation\Helpers\AddParticipants;
use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Actions\Conversation\Helpers\GenerateConversationPublicId;
use App\Enums\ConversationKind;
use App\Models\AiAgent;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StartChat
{
    /**
     * How long a title made from the first message is, before its ellipsis.
     */
    public const int TITLE_FROM_MESSAGE_LENGTH = 60;

    public function __construct(
        private readonly GenerateConversationPublicId $generateConversationPublicId,
        private readonly ReplyToConversation $replyToConversation,
        private readonly BroadcastConversationChange $broadcastConversationChange,
        private readonly AddParticipants $addParticipants,
    ) {}

    /**
     * Start a chat between a person and one of their own usable agents, about a project when one
     * is given: the agent can then reach that project. Its title is the one given, else the first
     * message shortened, else the agent's name. A first message is posted as the person's reply,
     * so the agent starts answering it straight away.
     *
     * @throws ValidationException when the agent is not one this person can use
     */
    public function handle(User $person, StartChatData $data, ?Container $project = null): Conversation
    {
        $agent = AiAgent::query()
            ->usableBy($person)
            ->where('public_id', $data->agent_public_id)
            ->first();

        if ($agent === null) {
            throw ValidationException::withMessages([
                'agent_public_id' => ['The selected agent is not available.'],
            ]);
        }

        $conversation = DB::transaction(function () use ($person, $agent, $data, $project): Conversation {
            $conversation = Conversation::create([
                'public_id' => $this->generateConversationPublicId->handle(),
                'stack_id' => $person->stack_id,
                'container_id' => $project?->id,
                'kind' => ConversationKind::Chat,
                'title' => $this->title($data, $agent),
                'created_by' => $person->id,
            ]);

            $this->addParticipants->insert($conversation, [(int) $person->id, (int) $agent->user_id]);

            return $conversation;
        });

        if ($data->body !== null) {
            $this->replyToConversation->handle($person, $conversation, new ReplyToConversationData($data->body));
        } else {
            $this->broadcastConversationChange->toPeople($conversation, [(int) $person->id]);
        }

        return $conversation;
    }

    private function title(StartChatData $data, AiAgent $agent): string
    {
        if ($data->title !== null && trim($data->title) !== '') {
            return trim($data->title);
        }

        if ($data->body !== null && trim($data->body) !== '') {
            return Str::limit(Str::squish($data->body), self::TITLE_FROM_MESSAGE_LENGTH);
        }

        return Str::limit("Chat with {$agent->name}", RenameChatData::MAX_TITLE_LENGTH, '');
    }
}
