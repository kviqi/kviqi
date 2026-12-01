<?php

namespace App\Actions\DeviceSignIn;

use App\Actions\DeviceSignIn\Data\DeviceSignInStartedData;
use App\Actions\DeviceSignIn\Data\StartDeviceSignInData;
use App\Actions\Shared\Helpers\DeviceCodes;
use App\Models\DeviceSignIn;

class StartDeviceSignIn
{
    public function __construct(
        private readonly DeviceCodes $deviceCodes,
    ) {}

    /**
     * Start signing in the desktop app. A person approves the user code in the browser.
     */
    public function handle(StartDeviceSignInData $data): DeviceSignInStartedData
    {
        DeviceSignIn::query()->where('expires_at', '<', now())->delete();

        $deviceCode = $this->deviceCodes->newDeviceCode();
        $userCode = $this->deviceCodes->uniqueUserCode(DeviceSignIn::class);
        $expiresAt = now()->addMinutes(DeviceCodes::LIFETIME_MINUTES);

        DeviceSignIn::create([
            'device_name' => $data->device_name,
            'device_code_hash' => DeviceCodes::hash($deviceCode),
            'user_code' => $userCode,
            'expires_at' => $expiresAt,
        ]);

        return new DeviceSignInStartedData(
            device_code: $deviceCode,
            user_code: $userCode,
            verification_url: route('device.show', ['code' => $userCode]),
            expires_at: $expiresAt->toIso8601String(),
            poll_after_seconds: DeviceCodes::POLL_AFTER_SECONDS,
        );
    }
}
