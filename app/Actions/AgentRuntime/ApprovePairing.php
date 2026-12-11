<?php

namespace App\Actions\AgentRuntime;

use App\Actions\AgentRuntime\Data\ApprovePairingData;
use App\Actions\Shared\Helpers\DeviceCodes;
use App\Models\AiRuntimePairing;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ApprovePairing
{
    /**
     * Approve a daemon for the signed-in person. The runtime belongs to them, and gets the name
     * they give it, or else the one the machine sent.
     *
     * @throws ValidationException when the code is unknown, expired or already used
     */
    public function handle(User $actor, ApprovePairingData $data): void
    {
        $approved = AiRuntimePairing::query()
            ->where('user_code', DeviceCodes::normalizeUserCode($data->user_code))
            ->where('expires_at', '>', now())
            ->whereNull('approved_by')
            ->update([
                'approved_by' => $actor->id,
                'stack_id' => $actor->stack_id,
                ...(filled($data->name) ? ['name' => trim($data->name)] : []),
            ]);

        if ($approved === 0) {
            throw ValidationException::withMessages([
                'user_code' => ['This code is not valid. Start pairing again to get a new one.'],
            ]);
        }
    }
}
