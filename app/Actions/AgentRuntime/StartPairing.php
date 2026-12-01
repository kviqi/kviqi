<?php

namespace App\Actions\AgentRuntime;

use App\Actions\AgentRuntime\Data\PairingStartedData;
use App\Actions\AgentRuntime\Data\StartPairingData;
use App\Actions\AgentRuntime\Helpers\CreateRuntimePairing;
use App\Actions\Shared\Helpers\DeviceCodes;

class StartPairing
{
    public function __construct(
        private readonly CreateRuntimePairing $createRuntimePairing,
    ) {}

    /**
     * Start pairing a daemon. A person approves the user code in the browser.
     */
    public function handle(StartPairingData $data): PairingStartedData
    {
        ['device_code' => $deviceCode, 'pairing' => $pairing] = $this->createRuntimePairing->handle($data->name);

        return new PairingStartedData(
            device_code: $deviceCode,
            user_code: $pairing->user_code,
            verification_url: route('runtimes.index', ['code' => $pairing->user_code]),
            expires_at: $pairing->expires_at->toIso8601String(),
            poll_after_seconds: DeviceCodes::POLL_AFTER_SECONDS,
        );
    }
}
