<?php

namespace App\Actions\DeviceSignIn;

use App\Actions\DeviceSignIn\Data\ApproveDeviceSignInData;
use App\Models\DeviceSignIn;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ApproveDeviceSignIn
{
    /**
     * Approve a desktop app sign-in for the signed-in person. The app's token belongs to them.
     *
     * @throws ValidationException when the actor is not a person, or the code is unknown, expired or already used
     */
    public function handle(User $actor, ApproveDeviceSignInData $data): void
    {
        if (! $actor->isPerson()) {
            throw ValidationException::withMessages([
                'user_code' => ['Agents cannot sign in to the desktop app.'],
            ]);
        }

        $approved = DeviceSignIn::query()
            ->pendingFor($data->user_code)
            ->update(['approved_by' => $actor->id]);

        if ($approved === 0) {
            throw ValidationException::withMessages([
                'user_code' => ['This code is not valid. Start signing in again in the app to get a new one.'],
            ]);
        }
    }
}
