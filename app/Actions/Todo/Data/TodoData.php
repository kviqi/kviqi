<?php

namespace App\Actions\Todo\Data;

use App\Models\Todo;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TodoData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $title,
        public readonly ?string $description,
        public readonly ?string $deadline,
        public readonly ?string $todo_date,
        public readonly ?string $remind_at,
        public readonly ?string $completed_at,
        public readonly bool $is_completed,
        public readonly bool $is_snoozed,
        public readonly ?TodoTaskSummaryData $task,
        public readonly ?TodoCommentSummaryData $comment,
        public readonly ?TodoMessageSummaryData $message,
        public readonly string $created_at,
        public readonly string $updated_at,
    ) {}

    public static function fromModel(Todo $todo): self
    {
        $todo->loadMissing(self::relations());

        return new self(
            public_id: $todo->public_id,
            title: $todo->title,
            description: $todo->description,
            deadline: $todo->deadline?->toDateString(),
            todo_date: $todo->todo_date?->toDateString(),
            remind_at: $todo->remind_at?->toIso8601String(),
            completed_at: $todo->completed_at?->toIso8601String(),
            is_completed: $todo->isCompleted(),
            is_snoozed: $todo->isSnoozed(),
            task: $todo->task !== null ? TodoTaskSummaryData::fromModel($todo->task) : null,
            comment: $todo->comment !== null ? TodoCommentSummaryData::fromModel($todo->comment) : null,
            message: $todo->conversationMessage !== null ? TodoMessageSummaryData::fromModel($todo->conversationMessage) : null,
            created_at: $todo->created_at->toIso8601String(),
            updated_at: $todo->updated_at->toIso8601String(),
        );
    }

    /**
     * What `fromModel` reads, for callers to eager load. A deleted comment still shows, and a
     * message's conversation is read past the stack scope, since the todo already belongs to the
     * viewer. A todo links to a message only while its owner is in that conversation: leaving it
     * clears the link (`LeaveChat`).
     *
     * @return array<array-key, mixed>
     */
    public static function relations(): array
    {
        return [
            'task.container',
            'comment' => fn ($query) => $query->withTrashed(),
            'comment.user',
            'comment.resultRun:id,result_comment_id,status,review_verdict,pull_request_url',
            'conversationMessage.author',
            'conversationMessage.conversation' => fn ($query) => $query->withoutGlobalScope('stack'),
        ];
    }
}
