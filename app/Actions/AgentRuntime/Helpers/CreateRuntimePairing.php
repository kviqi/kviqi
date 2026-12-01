<?php

namespace App\Actions\AgentRuntime\Helpers;

use App\Actions\Shared\Helpers\DeviceCodes;
use App\Models\AiRuntimePairing;
use App\Models\User;

class CreateRuntimePairing
{
    public function __construct(
        private readonly GenerateRuntimePairingPublicId $generateRuntimePairingPublicId,
        private readonly DeviceCodes $deviceCodes,
    ) {}

    /**
     * Start a pairing that lasts as long as a pairing code, clearing out
     * expired ones first. With `$approver` it is approved already, so its
     * device code works as an install token. A shared pairing makes a shared
     * machine of its stack.
     *
     * @return array{device_code: string, pairing: AiRuntimePairing}
     */
    public function handle(string $name, ?User $approver = null, bool $shared = false): array
    {
        AiRuntimePairing::query()->where('expires_at', '<', now())->delete();

        $deviceCode = $this->deviceCodes->newDeviceCode();

        $pairing = AiRuntimePairing::create([
            'public_id' => $this->generateRuntimePairingPublicId->handle(),
            'name' => $name,
            'device_code_hash' => DeviceCodes::hash($deviceCode),
            'user_code' => $this->deviceCodes->uniqueUserCode(AiRuntimePairing::class),
            'expires_at' => now()->addMinutes(DeviceCodes::LIFETIME_MINUTES),
            'approved_by' => $approver?->id,
            'is_shared' => $shared,
            'stack_id' => $approver?->stack_id,
        ]);

        return ['device_code' => $deviceCode, 'pairing' => $pairing];
    }
}
