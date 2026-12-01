<?php

namespace App\Http\Controllers\Api;

use App\Actions\User\Data\MeData;
use App\Actions\User\GetMe;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class MeController extends Controller
{
    public function __construct(
        private readonly GetMe $getMe,
    ) {}

    /** Return the authenticated user's bootstrap profile. */
    public function show(Request $request): MeData
    {
        return $this->getMe->handle($request->user());
    }
}
