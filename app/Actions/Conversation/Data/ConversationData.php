<?php

namespace App\Actions\Conversation\Data;

use App\Actions\Container\Data\ContainerSummaryData;
use App\Enums\ConversationKind;
use App\Enums\ConversationNotifications;
use App\Enums\ConversationVisibility;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A conversation as the viewer sees it in their inbox.
 */
#[TypeScript]
class ConversationData extends Data
{
    /**
     * @param  string|null  $title  a chat's title or a channel's name (without `#`), null for a direct conversation
     * @param  ConversationVisibility|null  $visibility  a channel's, null for anything else
     * @param  string|null  $description  a channel's description
     * @param  array<int, ConversationParticipantData>  $participants  everyone in it except the viewer
     * @param  int  $people_count  the people in it, the viewer included, not counting agents
     * @param  bool  $replies_start_agent  whether a plain reply starts the viewer's agent in it
     * @param  bool  $agents_start_on_tag  whether the viewer's agents in it start only when tagged with `@`:
     *                                     in a channel, or with more than one person or agent
     * @param  bool  $can_manage  whether the viewer created it or is a stack admin, so they can remove
     *                            anyone, and change a channel and its tools
     * @param  bool  $viewer_is_creator  whether the viewer started it
     * @param  int  $tool_count  the tools connected to a channel, 0 for anything else
     * @param  bool  $agent_working  whether an agent's run is answering in it right now
     * @param  array<int, ConversationWorkingAgentData>  $working_agents  the agents answering in it right now, oldest run first
     * @param  ConversationNotifications  $notifications  which new messages in it pop up for the viewer
     * @param  ContainerSummaryData|null  $container  the container it belongs to: a project's channel, or a
     *                                                chat's project, sprint or list; hidden when the viewer
     *                                                can no longer see it
     * @param  int  $attached_task_count  the tasks a chat is about (`Conversation::attachedTasks()`), 0 for anything else
     */
    public function __construct(
        public readonly string $public_id,
        public readonly ConversationKind $kind,
        public readonly ?string $title,
        public readonly ?ConversationVisibility $visibility,
        public readonly ?string $description,
        #[DataCollectionOf(ConversationParticipantData::class)]
        public readonly array $participants,
        public readonly int $people_count,
        public readonly ?ConversationMessageData $last_message,
        public readonly int $unread_count,
        public readonly bool $replies_start_agent,
        public readonly bool $agents_start_on_tag,
        public readonly bool $can_manage,
        public readonly bool $viewer_is_creator,
        public readonly int $tool_count,
        public readonly bool $agent_working,
        #[DataCollectionOf(ConversationWorkingAgentData::class)]
        public readonly array $working_agents,
        public readonly ConversationNotifications $notifications,
        public readonly ?ContainerSummaryData $container,
        public readonly int $attached_task_count,
        public readonly string $updated_at,
    ) {}
}
