<?php

namespace App\Actions\Container;

use App\Actions\Conversation\CreateChannel;
use App\Actions\Conversation\Data\ChannelData;
use App\Actions\Conversation\Helpers\AddParticipants;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateProjectChannel
{
    public function __construct(
        private readonly GetProjectChannel $getProjectChannel,
        private readonly CreateChannel $createChannel,
        private readonly AddParticipants $addParticipants,
    ) {}

    /**
     * Create a channel for the project, with the project's people in it, and show it on the
     * project's Chat tab.
     *
     * @throws ValidationException when the project has a channel already, or the name is taken
     */
    public function handle(User $person, Container $project, ChannelData $data): Conversation
    {
        $channel = DB::transaction(function () use ($person, $project, $data): Conversation {
            Container::query()->withoutGlobalScope('stack')->whereKey($project->id)->lockForUpdate()->first();

            if ($this->getProjectChannel->handle($project) !== null) {
                throw ValidationException::withMessages(['name' => 'This project has a channel already.']);
            }

            $channel = $this->createChannel->handle($person, $data);
            $channel->update(['container_id' => $project->id]);

            return $channel;
        });

        $this->addParticipants->handle($channel, $project->users()->people()->pluck('users.id')->map(fn (mixed $id): int => (int) $id)->all());

        return $channel;
    }
}
