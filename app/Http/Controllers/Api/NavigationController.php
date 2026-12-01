<?php

namespace App\Http\Controllers\Api;

use App\Actions\Navigation\Data\NavigationData;
use App\Actions\Navigation\GetNavigation;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NavigationController extends Controller
{
    public function __construct(
        private readonly GetNavigation $getNavigation,
    ) {}

    /** Return sidebar navigation data for the authenticated user's stack. */
    public function show(Request $request): NavigationData
    {
        return $this->getNavigation->handle($request->user());
    }
}
