<?php

namespace App\Actions\AgentRuntime\Helpers;

use App\Models\AiRuntime;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Whether someone a runtime works for used kviqi lately: its owner for their own runtime, anyone
 * in the stack for a shared one. While they have, the runtime checks in every few seconds, so an
 * agent starts soon after it is asked; otherwise it checks in less often.
 */
class RuntimeAttention
{
    /** How long after someone's last request their runtimes check in often. */
    public const int ATTENTIVE_FOR_SECONDS = 600;

    /** How rarely it is written, so a busy person doesn't write on every request. */
    private const int WRITE_EVERY_SECONDS = 60;

    /**
     * Record that this person is using kviqi, for their own runtimes and their stack's shared ones.
     */
    public function mark(User $person): void
    {
        if ($person->stack_id === null || ! Cache::add("in-use:user:{$person->id}:written", true, self::WRITE_EVERY_SECONDS)) {
            return;
        }

        Cache::put("in-use:user:{$person->id}", true, self::ATTENTIVE_FOR_SECONDS);
        Cache::put("in-use:stack:{$person->stack_id}", true, self::ATTENTIVE_FOR_SECONDS);
    }

    public function isAttentive(AiRuntime $runtime): bool
    {
        return Cache::has($runtime->is_shared ? "in-use:stack:{$runtime->stack_id}" : "in-use:user:{$runtime->owner_user_id}");
    }
}
