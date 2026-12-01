<?php

namespace App\Http\Controllers\Web;

use App\Actions\DeviceSignIn\ApproveDeviceSignIn;
use App\Actions\DeviceSignIn\Data\ApproveDeviceSignInData;
use App\Actions\DeviceSignIn\ShowDeviceSignIn;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeviceSignInController extends Controller
{
    public function __construct(
        private readonly ShowDeviceSignIn $showDeviceSignIn,
        private readonly ApproveDeviceSignIn $approveDeviceSignIn,
    ) {}

    /** Render the page where a person approves the desktop app's sign-in code. */
    public function show(Request $request): Response
    {
        $code = (string) $request->query('code', '');

        return Inertia::render('device/approve', [
            'sign_in' => $this->showDeviceSignIn->handle($code),
            'code' => $code,
        ]);
    }

    /** Approve the desktop app's sign-in code for the signed-in person. */
    public function approve(ApproveDeviceSignInData $data, Request $request): RedirectResponse
    {
        $this->approveDeviceSignIn->handle($request->user(), $data);

        Inertia::flash('device_signed_in', true);

        return redirect()->route('device.show');
    }
}
