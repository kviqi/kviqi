<?php

namespace App\Actions\Greptile;

use App\Actions\Greptile\Data\GreptileSettingsData;
use App\Actions\Greptile\Data\UpdateGreptileApiKeyData;
use App\Actions\Greptile\Helpers\EnsureGreptileRuntime;
use App\Actions\Greptile\Helpers\GreptileClient;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\StackGreptileSetting;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class SetGreptileApiKey
{
    public function __construct(
        private readonly GreptileClient $greptileClient,
        private readonly BroadcastStackChange $broadcastStackChange,
        private readonly EnsureGreptileRuntime $ensureGreptileRuntime,
        private readonly GetGreptileSettings $getGreptileSettings,
    ) {}

    /**
     * Check the key with one call to Greptile, then store it encrypted for the actor's stack, and
     * add the stack's shared Greptile runtime for code review agents if it has none.
     *
     * @throws ValidationException when Greptile does not accept the key
     */
    public function handle(User $actor, UpdateGreptileApiKeyData $data): GreptileSettingsData
    {
        if ($this->greptileClient->get($data->api_key, '/v1/whoami') === null) {
            throw ValidationException::withMessages([
                'api_key' => ['Greptile did not accept this key, or could not be reached.'],
            ]);
        }

        StackGreptileSetting::query()->updateOrCreate(
            ['stack_id' => $actor->stack_id],
            [
                'api_key' => $data->api_key,
                'api_key_verified_at' => now(),
            ],
        );

        $this->ensureGreptileRuntime->handle($actor);
        $this->broadcastStackChange->forUser($actor, 'greptile_settings');

        return $this->getGreptileSettings->handle($actor);
    }
}
