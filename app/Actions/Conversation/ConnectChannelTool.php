<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Data\ChannelToolData;
use App\Actions\Conversation\Data\ConnectChannelToolData;
use App\Actions\Conversation\Data\ConnectedChannelToolData;
use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Actions\User\Helpers\CreateSignInlessUser;
use App\Enums\UserKind;
use App\Models\Conversation;
use App\Models\ConversationIntegration;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConnectChannelTool
{
    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
        private readonly CreateSignInlessUser $createSignInlessUser,
    ) {}

    /**
     * Connect a tool to a channel. The tool gets its own integration user to post as, which is
     * never a person, a participant or an agent and can't sign in, and a new key. Only the key's
     * sha256 hash and first characters are kept, so the key and the webhook URL that holds it are
     * returned this once, with the URL to post to with the key as a bearer token. Only the channel's
     * creator and stack admins may.
     *
     * @throws AuthorizationException when the person is neither the channel's creator nor a stack admin
     * @throws ValidationException when the conversation is not a channel
     */
    public function handle(User $person, Conversation $channel, ConnectChannelToolData $data): ConnectedChannelToolData
    {
        if (! $channel->isChannel()) {
            throw ValidationException::withMessages([
                'name' => ['Tools can only be connected to a channel.'],
            ]);
        }

        if (! $channel->isManageableBy($person)) {
            throw new AuthorizationException('Only the channel\'s creator and stack admins can connect tools.');
        }

        $key = ConversationIntegration::newKey();

        $tool = DB::transaction(function () use ($person, $channel, $data, $key): ConversationIntegration {
            $publicId = $this->generatePublicId->unique(length: 10, modelClass: ConversationIntegration::class);

            $user = $this->createSignInlessUser->handle(UserKind::Integration, (int) $channel->stack_id, $data->name, $data->avatar_emoji, $publicId);

            return ConversationIntegration::create([
                'public_id' => $publicId,
                'conversation_id' => $channel->id,
                'user_id' => $user->id,
                'created_by' => $person->id,
                'token_hash' => ConversationIntegration::hash($key),
                'token_prefix' => ConversationIntegration::shownPrefix($key),
            ])->setRelations(['user' => $user, 'creator' => $person]);
        });

        return new ConnectedChannelToolData(
            tool: ChannelToolData::fromModel($tool),
            key: $key,
            hook_url: route('api.hooks.channel'),
            webhook_url: route('api.hooks.channel.key', ['key' => $key]),
        );
    }
}
