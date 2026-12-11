<?php

namespace App\Actions\AgentRuntime;

use App\Actions\AgentRuntime\Data\PairingStatusData;
use App\Actions\AgentRuntime\Data\PollPairingData;
use App\Actions\AgentRuntime\Helpers\GenerateAgentRuntimePublicId;
use App\Actions\Shared\Helpers\DeviceCodes;
use App\Models\AiRuntime;
use App\Models\AiRuntimePairing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PollPairing
{
    public function __construct(
        private readonly GenerateAgentRuntimePublicId $generateAgentRuntimePublicId,
    ) {}

    /**
     * Check a pairing. Once approved, create the runtime and return its token one time.
     *
     * @throws ValidationException when the device code is unknown or expired
     */
    public function handle(PollPairingData $data): PairingStatusData
    {
        return DB::transaction(function () use ($data): PairingStatusData {
            $pairing = AiRuntimePairing::query()
                ->where('device_code_hash', DeviceCodes::hash($data->device_code))
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if ($pairing === null) {
                throw ValidationException::withMessages([
                    'device_code' => ['This pairing has expired or was already used.'],
                ]);
            }

            if ($pairing->approved_by === null) {
                return new PairingStatusData(approved: false);
            }

            $token = Str::random(64);
            $runtime = AiRuntime::create([
                'public_id' => $this->generateAgentRuntimePublicId->handle(),
                'stack_id' => $pairing->stack_id,
                'owner_user_id' => $pairing->approved_by,
                'is_shared' => $pairing->is_shared,
                // Only an install token's poll sends a name; a code pairing keeps the one it started or was approved with.
                'name' => $data->name ?? $pairing->name,
                'token_hash' => hash('sha256', $token),
            ]);

            $pairing->delete();

            return new PairingStatusData(
                approved: true,
                runtime_token: $token,
                runtime_public_id: $runtime->public_id,
            );
        });
    }
}
