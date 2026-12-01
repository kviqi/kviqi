<?php

namespace App\Actions\Container;

use App\Models\Container;
use App\Models\Conversation;

class GetProjectChannel
{
    /**
     * The channel on the project's Chat tab, or null when it has none.
     */
    public function handle(Container $project): ?Conversation
    {
        /** @var Conversation|null */
        return $project->channel()->withoutGlobalScope('stack')->first();
    }
}
