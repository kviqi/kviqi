<?php

namespace App\Http\Controllers\Api;

use App\Actions\Search\Data\SearchQueryData;
use App\Actions\Search\Data\SearchResultsData;
use App\Actions\Search\Search;
use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SearchController extends Controller
{
    public function __construct(
        private readonly Search $search,
    ) {}

    /** Search tasks, containers, comments, and todos for the command palette. */
    public function show(SearchQueryData $data, Request $request): SearchResultsData
    {
        Gate::authorize('viewAny', Task::class);

        return $this->search->handle($request->user(), $data);
    }
}
