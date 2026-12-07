<?php

namespace App\Actions\Conversation;

use App\Actions\Container\Helpers\ApplyVisibleContainersScope;
use App\Actions\Conversation\Data\ConversationData;
use App\Actions\Conversation\Data\ListChatsData;
use App\Actions\Conversation\Helpers\BuildConversationData;
use App\Enums\ConversationKind;
use App\Models\AiAgent;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ListChats
{
    public const int LIMIT = 100;

    public function __construct(
        private readonly BuildConversationData $buildConversationData,
        private readonly ApplyVisibleContainersScope $applyVisibleContainersScope,
    ) {}

    /**
     * The person's chats, in one container and with one agent when given, latest activity first,
     * as their inbox summarises them, with each one's container and how many tasks it is about.
     * Chats that belong to a container are included, though the Chat sidebar leaves them out.
     *
     * @param  Container|null  $container  one the caller checked the person can see
     * @return Collection<int, ConversationData>
     */
    public function handle(User $person, ?Container $container = null, ?AiAgent $agent = null): Collection
    {
        $chats = $this->buildConversationData
            ->withSummary(Conversation::query()->withParticipant($person), $person)
            ->where('kind', ConversationKind::Chat->value)
            ->when($container !== null, fn (Builder $inContainer) => $inContainer->where('container_id', $container?->id))
            ->when($agent !== null, fn (Builder $withAgent) => $withAgent->whereHas(
                'participants',
                fn (Builder $participants) => $participants->where('user_id', $agent?->user_id),
            ))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get();

        return $this->buildConversationData->summaries($chats, $person);
    }

    /**
     * The same, with the container and agent named by public id: the container one the person
     * can see, the agent one they can use.
     *
     * @return Collection<int, ConversationData>
     *
     * @throws ModelNotFoundException when the container is not visible to the person
     * @throws ValidationException when the agent is not one they can use
     */
    public function handleData(User $person, ListChatsData $data): Collection
    {
        $container = $data->container_public_id === null ? null : $this->applyVisibleContainersScope
            ->handle(Container::query()->withoutGlobalScope('stack'), $person)
            ->where('public_id', $data->container_public_id)
            ->firstOrFail();

        $agent = $data->agent_public_id === null ? null : AiAgent::query()
            ->usableBy($person)
            ->where('public_id', $data->agent_public_id)
            ->first();

        if ($data->agent_public_id !== null && $agent === null) {
            throw ValidationException::withMessages(['agent_public_id' => ['The selected agent is not available.']]);
        }

        return $this->handle($person, $container, $agent);
    }

    /**
     * The person's chats with the agent in their direct conversation with it, for its details
     * panel. None for a chat, a channel, a conversation with a person, or an agent the person may
     * not open, such as a colleague's that wrote to them.
     *
     * @return Collection<int, ConversationData>
     */
    public function withAgentOf(User $person, Conversation $conversation): Collection
    {
        if (! $conversation->isDirect()) {
            return collect();
        }

        $agent = AiAgent::query()
            ->viewableBy($person)
            ->whereIn('user_id', $conversation->participants()->where('user_id', '!=', $person->id)->select('user_id'))
            ->first();

        return $agent === null ? collect() : $this->handle($person, agent: $agent);
    }
}
