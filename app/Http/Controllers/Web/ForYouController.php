<?php

namespace App\Http\Controllers\Web;

use App\Actions\ForYou\CountForYou;
use App\Actions\ForYou\Data\ListForYouData;
use App\Actions\ForYou\ListForYou;
use App\Http\Controllers\Controller;
use App\Models\Todo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ForYouController extends Controller
{
    public function __construct(
        private readonly ListForYou $listForYou,
        private readonly CountForYou $countForYou,
    ) {}

    /** Render everything for the person in one page: what waits on them, their todos and their updates. */
    public function index(ListForYouData $data, Request $request): Response
    {
        Gate::authorize('viewAny', Todo::class);

        return Inertia::render('for-you/index', [
            'view' => $data->view,
            'project' => $data->project,
            'for_you' => fn () => $this->listForYou->handle($request->user(), $data),
            'for_you_counts' => fn () => $this->countForYou->handle($request->user()),
        ]);
    }
}
