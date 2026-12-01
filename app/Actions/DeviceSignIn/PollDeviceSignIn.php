<?php

namespace App\Actions\DeviceSignIn;

use App\Actions\ApiToken\CreateApiToken;
use App\Actions\ApiToken\Data\CreateApiTokenData;
use App\Actions\DeviceSignIn\Data\DeviceSignInStatusData;
use App\Actions\DeviceSignIn\Data\PollDeviceSignInData;
use App\Actions\Shared\Helpers\DeviceCodes;
use App\Models\DeviceSignIn;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PollDeviceSignIn
{
    public function __construct(
        private readonly CreateApiToken $createApiToken,
    ) {}

    /**
     * Check a device sign-in. Once approved, create a personal token for the approver and return it one time.
     *
     * @throws ValidationException when the device code is unknown or expired
     */
    public function handle(PollDeviceSignInData $data): DeviceSignInStatusData
    {
        $deviceCodeHash = DeviceCodes::hash($data->device_code);

        if ($this->find($deviceCodeHash)->approved_by === null) {
            return new DeviceSignInStatusData(approved: false);
        }

        return DB::transaction(function () use ($deviceCodeHash): DeviceSignInStatusData {
            $signIn = $this->find($deviceCodeHash, lock: true);

            $result = $this->createApiToken->handle(
                User::query()->findOrFail($signIn->approved_by),
                new CreateApiTokenData(name: "kviqi desktop on {$signIn->device_name}"),
            );

            $signIn->delete();

            return new DeviceSignInStatusData(approved: true, token: $result->token);
        });
    }

    /**
     * The unexpired sign-in for a device code. Only the poll that issues the token locks it.
     *
     * @throws ValidationException when the device code is unknown or expired
     */
    private function find(string $deviceCodeHash, bool $lock = false): DeviceSignIn
    {
        $signIn = DeviceSignIn::query()
            ->where('device_code_hash', $deviceCodeHash)
            ->where('expires_at', '>', now())
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();

        if ($signIn === null) {
            throw ValidationException::withMessages([
                'device_code' => ['This sign-in has expired or was already used.'],
            ]);
        }

        return $signIn;
    }
}
