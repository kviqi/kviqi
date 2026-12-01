<?php

namespace App\Http\Controllers\Api;

use App\Actions\Todo\CompleteTodo;
use App\Actions\Todo\CountTodos;
use App\Actions\Todo\CreateTodo;
use App\Actions\Todo\Data\CreateTodoData;
use App\Actions\Todo\Data\ListTodosData;
use App\Actions\Todo\Data\TodoCountsData;
use App\Actions\Todo\Data\TodoData;
use App\Actions\Todo\Data\UpdateTodoData;
use App\Actions\Todo\DeleteTodo;
use App\Actions\Todo\GetTodo;
use App\Actions\Todo\ListTodos;
use App\Actions\Todo\ReopenTodo;
use App\Actions\Todo\UpdateTodo;
use App\Http\Controllers\Controller;
use App\Models\Todo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class TodoController extends Controller
{
    public function __construct(
        private readonly ListTodos $listTodos,
        private readonly CountTodos $countTodos,
        private readonly GetTodo $getTodo,
        private readonly CreateTodo $createTodo,
        private readonly UpdateTodo $updateTodo,
        private readonly CompleteTodo $completeTodo,
        private readonly ReopenTodo $reopenTodo,
        private readonly DeleteTodo $deleteTodo,
    ) {}

    /**
     * Return the authenticated user's personal todos.
     *
     * @return Collection<int, TodoData>
     */
    public function index(ListTodosData $data, Request $request): Collection
    {
        Gate::authorize('viewAny', Todo::class);

        return $this->listTodos->handle($request->user(), $data);
    }

    /** Return how many open todos the Active and Upcoming views hold. */
    public function counts(Request $request): TodoCountsData
    {
        Gate::authorize('viewAny', Todo::class);

        return $this->countTodos->handle($request->user());
    }

    /** Return a single personal todo. */
    public function show(Todo $todo): TodoData
    {
        Gate::authorize('view', $todo);

        return $this->getTodo->handle($todo);
    }

    /** Create a personal todo. */
    public function store(CreateTodoData $data, Request $request): TodoData
    {
        Gate::authorize('create', Todo::class);

        return $this->createTodo->handle($request->user(), $data);
    }

    /** Update a personal todo. */
    public function update(UpdateTodoData $data, Todo $todo, Request $request): TodoData
    {
        Gate::authorize('update', $todo);

        return $this->updateTodo->handle($request->user(), $todo, $data);
    }

    /** Mark a personal todo as completed. */
    public function complete(Todo $todo): TodoData
    {
        Gate::authorize('update', $todo);

        return $this->completeTodo->handle($todo);
    }

    /** Reopen a completed personal todo. */
    public function reopen(Todo $todo): TodoData
    {
        Gate::authorize('update', $todo);

        return $this->reopenTodo->handle($todo);
    }

    /** Delete a personal todo. */
    public function destroy(Todo $todo): Response
    {
        Gate::authorize('delete', $todo);

        $this->deleteTodo->handle($todo);

        return response()->noContent();
    }
}
