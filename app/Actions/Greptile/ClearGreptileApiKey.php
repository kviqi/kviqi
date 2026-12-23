<?php

namespace App\Actions\Greptile;

use App\Actions\AgentRuntime\RevokeRuntime;
use App\Actions\Greptile\Data\GreptileSettingsData;
use App\Actions\Realtime\BroadcastStackChange;
use App\Enums\RuntimeKind;
use App\Models\AiRuntime;
use App\Models\StackGreptileSetting;
use App\Models\User;

class ClearGreptileApiKey
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
        private readonly RevokeRuntime $revokeRuntime,
        private readonly GetGreptileSettings $getGreptileSettings,
    ) {}

    /**
     * Remove the stack's Greptile API key. Pull requests then stop showing Greptile's reviews, and
     * the stack's Greptile runtime is removed until a key is saved again.
     */
    public function handle(User $actor): GreptileSettingsData
    {
        StackGreptileSetting::query()->where('stack_id', $actor->stack_id)->delete();

        AiRuntime::query()
            ->withoutGlobalScopes()
            ->where('stack_id', $actor->stack_id)
            ->where('kind', RuntimeKind::Greptile)
            ->whereNull('revoked_at')
            ->get()
            ->each(fn (AiRuntime $runtime) => $this->revokeRuntime->handle($runtime));

        $this->broadcastStackChange->forUser($actor, 'greptile_settings');

        return $this->getGreptileSettings->handle($actor);
    }
}
