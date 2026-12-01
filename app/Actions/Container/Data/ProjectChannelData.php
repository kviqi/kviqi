<?php

namespace App\Actions\Container\Data;

use App\Enums\ConversationVisibility;
use App\Models\Conversation;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The channel on a project's Chat tab, as the viewer sees it. Someone not in a public channel can
 * join it from the tab. A private one stays closed to them until someone in it adds them.
 */
#[TypeScript]
class ProjectChannelData extends Data
{
    /**
     * @param  bool  $is_member  whether the viewer is in it, so the tab shows its messages
     */
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly ConversationVisibility $visibility,
        public readonly bool $is_member,
    ) {}

    public static function fromModel(Conversation $channel, bool $isMember): self
    {
        return new self(
            public_id: $channel->public_id,
            name: (string) $channel->title,
            visibility: $channel->visibility,
            is_member: $isMember,
        );
    }
}
