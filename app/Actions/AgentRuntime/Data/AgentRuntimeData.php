<?php

namespace App\Actions\AgentRuntime\Data;

use App\Enums\AgentKind;
use App\Enums\RuntimeKind;
use App\Models\AiRuntime;
use App\Models\User;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class AgentRuntimeData extends Data
{
    /**
     * @param  list<AgentKind>|null  $agent_kinds  the kinds of agent it can run, or null for any
     * @param  array<int, RuntimeToolData>  $tools
     * @param  list<string>  $unavailable_tools  tools found here that it can't run, such as a personal tool on a shared machine
     */
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly RuntimeKind $kind,
        public readonly ?array $agent_kinds,
        public readonly ?string $owner_name,
        public readonly bool $is_shared,
        public readonly bool $can_revoke,
        public readonly ?string $daemon_version,
        public readonly ?string $last_seen_at,
        public readonly ?string $revoked_at,
        /** Whether it checked in within the last 90 seconds; a hosted runtime always is. */
        public readonly bool $is_online,
        #[DataCollectionOf(RuntimeToolData::class)]
        public readonly array $tools,
        public readonly array $unavailable_tools,
        /** The model an API runtime's agents use when they don't name one; null for other runtimes. */
        public readonly ?string $default_model = null,
    ) {}

    /**
     * Reads the loaded `owner`.
     */
    public static function fromModel(AiRuntime $runtime, User $viewer): self
    {
        return new self(
            public_id: $runtime->public_id,
            name: $runtime->name,
            kind: $runtime->kind,
            agent_kinds: $runtime->kind->agentKinds(),
            owner_name: $runtime->owner?->name,
            is_shared: $runtime->is_shared,
            can_revoke: $viewer->can('delete', $runtime),
            daemon_version: $runtime->daemon_version,
            last_seen_at: $runtime->last_seen_at?->toIso8601String(),
            revoked_at: $runtime->revoked_at?->toIso8601String(),
            is_online: $runtime->isOnline(),
            tools: RuntimeToolData::collect($runtime->tools()),
            unavailable_tools: $runtime->unavailableTools(),
            default_model: $runtime->defaultModel(),
        );
    }
}
