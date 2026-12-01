<?php

namespace App\Http\Controllers\Web;

use App\Actions\Shared\Data\ToggleReactionData;
use App\Actions\TaskComment\CreateTaskComment;
use App\Actions\TaskComment\Data\CreateTaskCommentData;
use App\Actions\TaskComment\Data\TaskCommentData;
use App\Actions\TaskComment\Data\UpdateTaskCommentData;
use App\Actions\TaskComment\DeleteTaskComment;
use App\Actions\TaskComment\ListTaskComments;
use App\Actions\TaskComment\ToggleTaskCommentReaction;
use App\Actions\TaskComment\UpdateTaskComment;
use App\Actions\Todo\CreateTodoFromComment;
use App\Actions\Todo\Data\CreateTodoFromCommentData;
use App\Actions\Todo\Data\TodoData;
use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\Todo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class TaskCommentController extends Controller
{
    public function __construct(
        private readonly ListTaskComments $listTaskComments,
        private readonly CreateTaskComment $createTaskComment,
        private readonly UpdateTaskComment $updateTaskComment,
        private readonly DeleteTaskComment $deleteTaskComment,
        private readonly ToggleTaskCommentReaction $toggleTaskCommentReaction,
        private readonly CreateTodoFromComment $createTodoFromComment,
    ) {}

    /**
     * @return Collection<int, TaskCommentData>
     */
    public function index(Task $task, Request $request): Collection
    {
        Gate::authorize('view', $task);

        return $this->listTaskComments->handle($request->user(), $task);
    }

    public function store(CreateTaskCommentData $data, Task $task, Request $request): RedirectResponse|TaskCommentData
    {
        Gate::authorize('view', $task);

        $comment = $this->createTaskComment->handle($request->user(), $task, $data);

        if ($request->wantsJson()) {
            return $comment;
        }

        return redirect()->back();
    }

    public function update(UpdateTaskCommentData $data, TaskComment $comment, Request $request): RedirectResponse|TaskCommentData
    {
        Gate::authorize('update', $comment);

        $updated = $this->updateTaskComment->handle($request->user(), $comment, $data);

        if ($request->wantsJson()) {
            return $updated;
        }

        return redirect()->back();
    }

    public function destroy(TaskComment $comment, Request $request): RedirectResponse|Response
    {
        Gate::authorize('delete', $comment);

        $this->deleteTaskComment->handle($comment);

        if ($request->wantsJson()) {
            return response()->noContent();
        }

        return redirect()->back();
    }

    public function react(ToggleReactionData $data, TaskComment $comment, Request $request): RedirectResponse|TaskCommentData
    {
        $comment->loadMissing('task');

        Gate::authorize('view', $comment->task);

        $result = $this->toggleTaskCommentReaction->handle($request->user(), $comment, $data);

        if ($request->wantsJson()) {
            return $result;
        }

        return redirect()->back();
    }

    public function storeTodo(CreateTodoFromCommentData $data, TaskComment $comment, Request $request): RedirectResponse|TodoData
    {
        Gate::authorize('create', Todo::class);

        $comment->loadMissing('task');

        Gate::authorize('view', $comment->task);

        $todo = $this->createTodoFromComment->handle($request->user(), $comment, $data);

        if ($request->wantsJson()) {
            return $todo;
        }

        return redirect()->back();
    }
}
