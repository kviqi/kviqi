<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A person's role in their stack, from most to least access: admin, member, guest.
 *
 * Callers ask a permission method (through the same-named `User` methods, which
 * also let platform admins through) rather than comparing roles. A new role, such
 * as a developer role that alone may use shared agents, is one case here and
 * changes to these methods; no caller changes.
 *
 * The developer role ("Limit who may use shared agents", 2WjvnrxF5d) fits as admin >
 * developer > member > guest. `canStartSharedAgents` would then be true for admins and
 * developers only, while `canUseStackTools` (stack settings, teams, status sets) and
 * `seesWholeStack` stay true for members. They are separate methods for that split, even
 * though today both only shut out guests. Every method below is `!== Guest` today; each
 * is its own seam, so don't merge them.
 *
 * A guest is someone outside the company. They see and work only in the projects,
 * lists and sprints they are a member of. There is no guest access to a single
 * task: to share one task, place it in a list the guest is a member of.
 */
#[TypeScript]
enum StackRole: string
{
    case Admin = 'admin';
    case Member = 'member';
    case Guest = 'guest';

    /**
     * Whether stack-visible containers, people and channels are visible. Guests
     * only see the containers they are a member of.
     */
    public function seesWholeStack(): bool
    {
        return $this !== self::Guest;
    }

    /**
     * Whether this role may start, mention, chat with or create agents.
     */
    public function canStartSharedAgents(): bool
    {
        return $this !== self::Guest;
    }

    /**
     * Whether this role sees the agent runs on the tasks it can see, with their steps. A
     * run's steps can hold what the agent read with its requester's wider access, so a
     * guest sees none. A developer role would leave this true for members.
     */
    public function seesAgentRuns(): bool
    {
        return $this !== self::Guest;
    }

    /**
     * Whether this role may create, rename or delete containers, change their
     * membership, and create tags, statuses and status sets.
     */
    public function canManageContainers(): bool
    {
        return $this !== self::Guest;
    }

    /**
     * Whether this role may delete the tasks it can see. Tasks don't record who made
     * them, so a guest can't delete any, and closes them instead.
     */
    public function canDeleteTasks(): bool
    {
        return $this !== self::Guest;
    }

    /**
     * Whether this role may use routines.
     */
    public function canUseRoutines(): bool
    {
        return $this !== self::Guest;
    }

    /**
     * Whether this role may use the stack-wide tools: agents, skills, routines,
     * runtimes, connections, invites, teams, status sets and stack settings.
     */
    public function canUseStackTools(): bool
    {
        return $this !== self::Guest;
    }

    /**
     * The values, for validation and MCP schemas.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $role): string => $role->value, self::cases());
    }
}
