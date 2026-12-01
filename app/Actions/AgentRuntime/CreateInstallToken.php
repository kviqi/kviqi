<?php

namespace App\Actions\AgentRuntime;

use App\Actions\AgentRuntime\Data\CreateInstallTokenData;
use App\Actions\AgentRuntime\Data\InstallTokenData;
use App\Actions\AgentRuntime\Helpers\CreateRuntimePairing;
use App\Models\User;

class CreateInstallToken
{
    /** What a token's runtime is called until the machine sends its own name. */
    private const string PLACEHOLDER_NAME = 'New machine';

    private const string SHARED_PLACEHOLDER_NAME = 'New shared machine';

    public function __construct(
        private readonly CreateRuntimePairing $createRuntimePairing,
    ) {}

    /**
     * A pairing the person has already approved, whose device code is the
     * token. `kviqi setup --token` redeems it once through `PollPairing`.
     * Callers check `share-runtimes` before asking for a shared one.
     */
    public function handle(User $user, CreateInstallTokenData $data = new CreateInstallTokenData): InstallTokenData
    {
        ['device_code' => $token, 'pairing' => $pairing] = $this->createRuntimePairing->handle(
            $data->shared ? self::SHARED_PLACEHOLDER_NAME : self::PLACEHOLDER_NAME,
            $user,
            $data->shared,
        );

        return new InstallTokenData(token: $token, expires_at: $pairing->expires_at->toIso8601String());
    }
}
