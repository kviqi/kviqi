<?php

namespace App\Http\Controllers\Web;

use App\Actions\Search\Data\SearchHitData;
use App\Actions\Search\Data\SearchQueryData;
use App\Actions\Search\Data\SearchResultsData;
use App\Actions\Search\Data\SearchTasksQueryData;
use App\Actions\Search\Search;
use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\LaravelData\DataCollection;

class SearchController extends Controller
{
    public function __construct(
        private readonly Search $search,
    ) {}

    /** Search tasks, containers, comments, and todos for the command palette (JSON). */
    public function show(SearchQueryData $data, Request $request): SearchResultsData
    {
        Gate::authorize('viewAny', Task::class);

        return $this->search->handle($request->user(), $data);
    }

    /**
     * Search only tasks, inside one container when given, for task pickers (JSON).
     *
     * @return DataCollection<int, SearchHitData>
     */
    public function tasks(SearchTasksQueryData $data, Request $request): DataCollection
    {
        Gate::authorize('viewAny', Task::class);

        return SearchHitData::collect($this->search->tasks($request->user(), $data), DataCollection::class);
    }
}
