<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Fortify;

class PostAuthenticationRedirect
{
    public static function intended(Request $request, string $feature): RedirectResponse
    {
        $default = Fortify::redirects($feature);

        if ($request->user() !== null && ! $request->user()->hasStack()) {
            $default = route('onboarding.show');
        }

        return redirect()->intended($default);
    }
}
