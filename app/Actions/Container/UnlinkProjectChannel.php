<?php

namespace App\Actions\Container;

use App\Models\Container;

class UnlinkProjectChannel
{
    /**
     * Take the channel off the project's Chat tab. The channel and its messages stay.
     */
    public function handle(Container $project): void
    {
        $project->channel()->withoutGlobalScope('stack')->update(['container_id' => null]);
    }
}
