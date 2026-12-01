<?php

namespace App\Actions\Todo;

use App\Actions\Realtime\BroadcastUserChange;
use App\Actions\Todo\Data\CreateTodoFromCommentData;
use App\Actions\Todo\Data\TodoData;
use App\Actions\Todo\Helpers\GenerateTodoPublicId;
use App\Models\TaskComment;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateTodoFromComment
{
    public function __construct(
        private readonly GenerateTodoPublicId $generateTodoPublicId,
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * Create a personal todo linked to a comment (and its parent task).
     *
     * @throws ValidationException
     */
    public function handle(User $user, TaskComment $comment, CreateTodoFromCommentData $data): TodoData
    {
        if (
            Todo::query()
                ->where('user_id', $user->id)
                ->where('task_comment_id', $comment->id)
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'task_comment_id' => ['You already have a personal todo for this comment.'],
            ]);
        }

        $title = $data->title;

        if ($title === null || trim($title) === '') {
            $title = Str::limit(trim($comment->body), 255, '');
        }

        if ($title === '') {
            throw ValidationException::withMessages([
                'title' => ['The title field is required.'],
            ]);
        }

        $todo = Todo::create([
            'public_id' => $this->generateTodoPublicId->handle(),
            'user_id' => $user->id,
            'task_id' => $comment->task_id,
            'task_comment_id' => $comment->id,
            'title' => $title,
            'description' => $data->description,
            'deadline' => $data->deadline,
            'todo_date' => $data->todo_date,
            'remind_at' => $data->remind_at,
        ]);

        $this->broadcastUserChange->handle($user->id, 'todo', $todo->public_id);

        return TodoData::fromModel(
            $todo->fresh(TodoData::relations()),
        );
    }
}
