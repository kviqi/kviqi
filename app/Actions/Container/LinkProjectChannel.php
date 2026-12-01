<?php

namespace App\Actions\Container;

use App\Actions\Container\Data\LinkProjectChannelData;
use App\Enums\ConversationKind;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LinkProjectChannel
{
    public function __construct(
        private readonly UnlinkProjectChannel $unlinkProjectChannel,
    ) {}

    /**
     * Show a channel the person is in on the project's Chat tab, in place of the one there now.
     * A channel belongs to one project at a time.
     *
     * @throws ValidationException when the person is not in such a channel, or it belongs to another project
     */
    public function handle(User $person, Container $project, LinkProjectChannelData $data): Conversation
    {
        return DB::transaction(function () use ($person, $project, $data): Conversation {
            $channel = Conversation::query()
                ->withoutGlobalScope('stack')
                ->where('stack_id', $person->stack_id)
                ->where('kind', ConversationKind::Channel->value)
                ->where('public_id', $data->channel_public_id)
                ->withParticipant($person)
                ->lockForUpdate()
                ->first()
                ?? throw ValidationException::withMessages(['channel_public_id' => 'Pick a channel you are in.']);

            if ($channel->container_id !== null && (int) $channel->container_id !== (int) $project->id && $channel->container()->exists()) {
                throw ValidationException::withMessages(['channel_public_id' => "#{$channel->title} belongs to another project."]);
            }

            $this->unlinkProjectChannel->handle($project);
            $channel->update(['container_id' => $project->id]);

            return $channel;
        });
    }
}
