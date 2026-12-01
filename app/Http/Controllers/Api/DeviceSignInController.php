<?php

namespace App\Http\Controllers\Api;

use App\Actions\DeviceSignIn\Data\DeviceSignInStartedData;
use App\Actions\DeviceSignIn\Data\DeviceSignInStatusData;
use App\Actions\DeviceSignIn\Data\PollDeviceSignInData;
use App\Actions\DeviceSignIn\Data\StartDeviceSignInData;
use App\Actions\DeviceSignIn\PollDeviceSignIn;
use App\Actions\DeviceSignIn\StartDeviceSignIn;
use App\Http\Controllers\Controller;

/**
 * Transport-only justification: approval needs a browser login, so starting and
 * polling a device sign-in is API-only and approving it is web-only.
 */
class DeviceSignInController extends Controller
{
    public function __construct(
        private readonly StartDeviceSignIn $startDeviceSignIn,
        private readonly PollDeviceSignIn $pollDeviceSignIn,
    ) {}

    /** Start signing in the desktop app. */
    public function start(StartDeviceSignInData $data): DeviceSignInStartedData
    {
        return $this->startDeviceSignIn->handle($data);
    }

    /** Check whether a device sign-in has been approved. */
    public function poll(PollDeviceSignInData $data): DeviceSignInStatusData
    {
        return $this->pollDeviceSignIn->handle($data);
    }
}
