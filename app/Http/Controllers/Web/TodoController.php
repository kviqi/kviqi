<?php

namespace App\Http\Controllers\Web;

use App\Actions\ForYou\CountForYou;
use App\Actions\Todo\CompleteTodo;
use App\Actions\Todo\CreateTodo;
use App\Actions\Todo\Data\CreateTodoData;
use App\Actions\Todo\Data\ListTodosData;
use App\Actions\Todo\Data\UpdateTodoData;
use App\Actions\Todo\DeleteTodo;
use App\Actions\Todo\GetTodo;
use App\Actions\Todo\ListTodos;
use App\Actions\Todo\ReopenTodo;
use App\Actions\Todo\UpdateTodo;
use App\Enums\ForYouView;
use App\Http\Controllers\Controller;
use App\Models\Todo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TodoController extends Controller
{
    public function __construct(
        private readonly ListTodos $listTodos,
        private readonly CountForYou $countForYou,
        private readonly GetTodo $getTodo,
        private readonly CreateTodo $createTodo,
        private readonly UpdateTodo $updateTodo,
        private readonly CompleteTodo $completeTodo,
        private readonly ReopenTodo $reopenTodo,
        private readonly DeleteTodo $deleteTodo,
    ) {}

    /** Return JSON for the global sheet; the page itself is now the For you page. */
    public function index(ListTodosData $data, Request $request): RedirectResponse|Collection
    {
        Gate::authorize('viewAny', Todo::class);

        if (! $request->wantsJson()) {
            return redirect()->route('for-you.index', [
                'view' => $data->only_snoozed ? ForYouView::Upcoming : ForYouView::Everything,
            ]);
        }

        return $this->listTodos->handle($request->user(), $data);
    }

    /** Render a single personal todo. */
    public function show(Todo $todo, Request $request): Response
    {
        Gate::authorize('view', $todo);

        return Inertia::render('todos/show', [
            'todo' => $this->getTodo->handle($todo),
            'for_you_counts' => fn () => $this->countForYou->handle($request->user()),
        ]);
    }

    /** Create a personal todo. */
    public function store(CreateTodoData $data, Request $request): RedirectResponse
    {
        Gate::authorize('create', Todo::class);

        $this->createTodo->handle($request->user(), $data);

        return redirect()->back();
    }

    /** Update a personal todo. */
    public function update(UpdateTodoData $data, Todo $todo, Request $request): RedirectResponse
    {
        Gate::authorize('update', $todo);

        $this->updateTodo->handle($request->user(), $todo, $data);

        return redirect()->back();
    }

    /** Mark a personal todo as completed. */
    public function complete(Todo $todo): RedirectResponse
    {
        Gate::authorize('update', $todo);

        $this->completeTodo->handle($todo);

        return redirect()->back();
    }

    /** Reopen a completed personal todo. */
    public function reopen(Todo $todo): RedirectResponse
    {
        Gate::authorize('update', $todo);

        $this->reopenTodo->handle($todo);

        return redirect()->back();
    }

    /** Delete a personal todo. */
    public function destroy(Todo $todo): RedirectResponse
    {
        Gate::authorize('delete', $todo);

        $this->deleteTodo->handle($todo);

        return redirect()->back();
    }
}
