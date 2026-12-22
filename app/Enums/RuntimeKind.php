<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a runtime's work happens: a machine whose daemon syncs, a service kviqi calls itself, or
 * kviqi's own server calling a model's API with a key (`Api`).
 */
#[TypeScript]
enum RuntimeKind: string
{
    case Machine = 'machine';
    case CursorCloud = 'cursor_cloud';
    case Api = 'api';
    /** Greptile reviews pull requests for code review agents, with the stack's Greptile key. */
    case Greptile = 'greptile';

    /** Whether kviqi's server does the runtime's work, with no daemon. */
    public function isHosted(): bool
    {
        return $this !== self::Machine;
    }

    /**
     * The kinds of agent it can run, or null for any. Cursor Cloud's agents always work on a
     * repository, so it runs only coding agents. An API runtime has no checkout, git or tests, so
     * it runs only general agents. Greptile only reviews pull requests.
     *
     * @return list<AgentKind>|null
     */
    public function agentKinds(): ?array
    {
        return match ($this) {
            self::Machine => null,
            self::CursorCloud => [AgentKind::Coding],
            self::Api => [AgentKind::General],
            self::Greptile => [AgentKind::CodeReview],
        };
    }

    public function runs(AgentKind $kind): bool
    {
        return $this->agentKinds() === null || in_array($kind, $this->agentKinds(), true);
    }
}
