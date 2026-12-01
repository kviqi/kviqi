<?php

namespace App\Actions\Conversation\Data;

use App\Actions\AgentApproval\Data\AgentApprovalData;
use App\Actions\Task\Data\TaskAssigneeData;
use App\Actions\Task\Data\TaskSummaryData;
use App\Enums\ConversationMessageKind;
use App\Models\ConversationMessage;
use App\Models\Task;
use App\Models\User;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ConversationMessageData extends Data
{
    /**
     * @param  bool  $can_edit  whether the viewer wrote it as a person, so they can edit and delete it
     * @param  bool  $is_tool  whether a tool connected to the channel posted it, to tag it "Tool"
     * @param  string|null  $agent_owner_name  the person the authoring agent belongs to, null when a person or tool wrote it
     * @param  bool  $is_viewers_agent  whether the viewer's own agent wrote it
     * @param  array<int, ConversationMessageReactionData>  $reactions  one per emoji, in the order they were first used
     * @param  string|null  $edited_at  when its author last edited it, to show "(edited)"
     */
    public function __construct(
        public readonly string $public_id,
        public readonly string $conversation_public_id,
        public readonly TaskAssigneeData $author,
        public readonly bool $is_mine,
        public readonly bool $can_edit,
        public readonly bool $is_tool,
        public readonly ?string $agent_owner_name,
        public readonly bool $is_viewers_agent,
        public readonly ConversationMessageKind $kind,
        public readonly string $body,
        public readonly ?TaskSummaryData $task,
        public readonly ?AgentApprovalData $approval,
        #[DataCollectionOf(ConversationMessageReactionData::class)]
        public readonly array $reactions,
        public readonly ?string $edited_at,
        public readonly string $created_at,
    ) {}

    /**
     * @param  ConversationMessage  $message  with its `conversation` and `author` loaded, and an agent author's
     *                                        `agent.owner` when its owner should show
     * @param  Task|null  $visibleTask  the task the message is about, only when the viewer may see it
     * @param  list<ConversationMessageReactionData>  $reactions
     * @param  AgentApprovalData|null  $approval  the approval an approval message holds, as the viewer sees it,
     *                                            from `BuildAgentApprovalData`
     */
    public static function fromModel(ConversationMessage $message, User $viewer, ?Task $visibleTask, array $reactions = [], ?AgentApprovalData $approval = null): self
    {
        $author = $message->author;
        $agent = $author->isAgent() && $author->relationLoaded('agent') ? $author->agent : null;

        return new self(
            public_id: $message->public_id,
            conversation_public_id: $message->conversation->public_id,
            author: TaskAssigneeData::fromModel($author),
            is_mine: (int) $message->user_id === (int) $viewer->id,
            can_edit: $message->isEditableBy($viewer),
            is_tool: $author->isIntegration(),
            agent_owner_name: $agent !== null && $agent->relationLoaded('owner') ? $agent->owner?->name : null,
            is_viewers_agent: $agent !== null && (int) $agent->owner_user_id === (int) $viewer->id,
            kind: $message->kind,
            body: $message->body,
            task: $visibleTask !== null ? TaskSummaryData::fromModel($visibleTask) : null,
            approval: $approval,
            reactions: $reactions,
            edited_at: $message->edited_at?->toIso8601String(),
            created_at: $message->created_at->toIso8601String(),
        );
    }
}
