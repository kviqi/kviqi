<?php

namespace App\Actions\Container;

use App\Enums\ConversationKind;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\User;

class GetProjectAskChat
{
    /**
     * The person's latest chat with an agent about the project, from its Ask tab, or null when
     * they have none. Only they and the agent are in it.
     */
    public function handle(Container $project, User $person): ?Conversation
    {
        return Conversation::query()
            ->withoutGlobalScope('stack')
            ->where('container_id', $project->id)
            ->where('kind', ConversationKind::Chat->value)
            ->where('created_by', $person->id)
            ->withParticipant($person)
            ->latest('updated_at')
            ->latest('id')
            ->first();
    }
}
