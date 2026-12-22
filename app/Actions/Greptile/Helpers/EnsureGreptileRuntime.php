<?php

namespace App\Actions\Greptile\Helpers;

use App\Actions\AgentRuntime\Helpers\GenerateAgentRuntimePublicId;
use App\Actions\Greptile\StartGreptileReviewRun;
use App\Enums\RuntimeKind;
use App\Models\AiRuntime;
use App\Models\Stack;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class EnsureGreptileRuntime
{
    public function __construct(
        private readonly GenerateAgentRuntimePublicId $generatePublicId,
    ) {}

    /**
     * The stack's shared Greptile runtime: where its code review agents hand their reviews to
     * Greptile, with the stack's Greptile key. Added when it has none, and brought back when it
     * was removed, so the agents on it work again. The stack's row is locked meanwhile, so two keys
     * saved at once don't add two.
     */
    public function handle(User $stackAdmin): AiRuntime
    {
        return DB::transaction(function () use ($stackAdmin): AiRuntime {
            Stack::query()->whereKey($stackAdmin->stack_id)->lockForUpdate()->first(['id']);

            $runtime = AiRuntime::query()
                ->withoutGlobalScopes()
                ->where('stack_id', $stackAdmin->stack_id)
                ->where('kind', RuntimeKind::Greptile)
                ->latest('id')
                ->first();

            if ($runtime !== null) {
                $runtime->update(['revoked_at' => null]);

                return $runtime;
            }

            return AiRuntime::create([
                'public_id' => $this->generatePublicId->handle(),
                'stack_id' => $stackAdmin->stack_id,
                'owner_user_id' => $stackAdmin->id,
                'is_shared' => true,
                'name' => 'Greptile',
                'kind' => RuntimeKind::Greptile,
                'capabilities' => ['tools' => [['id' => StartGreptileReviewRun::TOOL, 'version' => null]]],
            ]);
        });
    }
}
