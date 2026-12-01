<?php

namespace App\Actions\Conversation\Data;

use App\Actions\Conversation\ListPublicChannels;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A public channel in "Browse channels".
 *
 * @see ListPublicChannels
 */
#[TypeScript]
class BrowseChannelData extends Data
{
    /**
     * @param  int  $people_count  the people in it, not counting agents
     * @param  bool  $joined  whether the viewer is in it
     */
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly ?string $description,
        public readonly int $people_count,
        public readonly bool $joined,
    ) {}
}
