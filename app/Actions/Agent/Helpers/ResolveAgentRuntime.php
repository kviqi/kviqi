<?php

namespace App\Actions\Agent\Helpers;

use App\Enums\AgentKind;
use App\Models\AiAgent;
use App\Models\AiRuntime;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class ResolveAgentRuntime
{
    /**
     * An agent runs on a machine its owner paired or, set up by a stack admin, on a shared
     * machine of the stack, with a tool found on that machine. A shared agent stays on shared
     * machines, so it never ends up on one person's computer, and a personal tool stays off
     * them. Some runtimes, such as Cursor Cloud, run only some kinds of agent.
     *
     * @param  AiAgent|null  $agent  the agent being changed, with its `runtime` loaded
     *
     * @throws ValidationException
     */
    public function handle(User $actor, string $runtimePublicId, string $tool, AgentKind $kind, ?AiAgent $agent = null): AiRuntime
    {
        $runtime = AiRuntime::query()
            ->where('public_id', $runtimePublicId)
            ->usableBy($actor)
            ->when($agent?->isShared(), fn (Builder $shared) => $shared->where('is_shared', true))
            ->first();

        if ($runtime === null) {
            throw ValidationException::withMessages([
                'runtime_public_id' => [$agent?->isShared()
                    ? 'A shared agent can only move to another shared machine.'
                    : 'Pick one of your own paired machines.'],
            ]);
        }

        if (! $runtime->hasTool($tool)) {
            throw ValidationException::withMessages([
                'tool' => ['That tool was not found on this machine.'],
            ]);
        }

        if (in_array($tool, $runtime->unavailableTools(), true)) {
            throw ValidationException::withMessages([
                'tool' => ['That tool runs only on your own machine, for your own agents.'],
            ]);
        }

        if (! $runtime->kind->runs($kind)) {
            throw ValidationException::withMessages([
                'kind' => ["{$runtime->name} can't run this kind of agent."],
            ]);
        }

        return $runtime;
    }
}
