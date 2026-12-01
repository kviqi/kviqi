<?php

namespace App\Actions\DeviceSignIn;

use App\Actions\DeviceSignIn\Data\DeviceSignInRequestData;
use App\Models\DeviceSignIn;

class ShowDeviceSignIn
{
    /**
     * Find the pending, unexpired sign-in for a user code, so the approval page can show which device asks.
     */
    public function handle(string $userCode): ?DeviceSignInRequestData
    {
        $signIn = DeviceSignIn::query()
            ->pendingFor($userCode)
            ->first(['user_code', 'device_name']);

        return $signIn === null
            ? null
            : new DeviceSignInRequestData(user_code: $signIn->user_code, device_name: $signIn->device_name);
    }
}
