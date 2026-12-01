<?php

namespace App\Http\Controllers\Api;

use App\Actions\ForYou\CountForYou;
use App\Actions\ForYou\Data\ForYouCountsData;
use App\Actions\ForYou\Data\ForYouData;
use App\Actions\ForYou\Data\ListForYouData;
use App\Actions\ForYou\ListForYou;
use App\Http\Controllers\Controller;
use App\Models\Todo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ForYouController extends Controller
{
    public function __construct(
        private readonly ListForYou $listForYou,
        private readonly CountForYou $countForYou,
    ) {}

    /** Return one view of everything for the person: what waits on them, their todos and their updates. */
    public function index(ListForYouData $data, Request $request): ForYouData
    {
        Gate::authorize('viewAny', Todo::class);

        return $this->listForYou->handle($request->user(), $data);
    }

    /** Return how much each For you view holds. */
    public function counts(Request $request): ForYouCountsData
    {
        Gate::authorize('viewAny', Todo::class);

        return $this->countForYou->handle($request->user());
    }
}
