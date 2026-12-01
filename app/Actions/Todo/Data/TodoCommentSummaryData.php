<?php

namespace App\Actions\Todo\Data;

use App\Enums\AgentRunStatus;
use App\Enums\PullRequestReviewDecision;
use App\Models\TaskComment;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TodoCommentSummaryData extends Data
{
    /**
     * @param  string  $body  the whole comment, which the For you page shows beside the todo
     * @param  string|null  $author_name  who wrote it, a person or an agent
     * @param  bool  $run_failed  whether it is the answer of an agent run that could not finish
     * @param  PullRequestReviewDecision|null  $review_verdict  what a code review run that posted it decided
     * @param  string|null  $pull_request_url  the pull request of the run that posted it
     */
    public function __construct(
        public readonly string $public_id,
        public readonly string $body_excerpt,
        public readonly bool $is_deleted,
        public readonly string $body = '',
        public readonly ?string $author_name = null,
        public readonly bool $author_is_agent = false,
        public readonly bool $run_failed = false,
        public readonly ?PullRequestReviewDecision $review_verdict = null,
        public readonly ?string $pull_request_url = null,
    ) {}

    /**
     * @param  TaskComment  $comment  with its `user` and `resultRun` loaded
     */
    public static function fromModel(TaskComment $comment): self
    {
        $body = $comment->body;
        $excerpt = mb_strlen($body) > 120
            ? mb_substr($body, 0, 117).'...'
            : $body;

        return new self(
            public_id: $comment->public_id,
            body_excerpt: $excerpt,
            is_deleted: $comment->trashed(),
            body: $body,
            author_name: $comment->user?->name,
            author_is_agent: $comment->user?->isAgent() ?? false,
            run_failed: $comment->resultRun?->status === AgentRunStatus::Failed,
            review_verdict: $comment->resultRun?->review_verdict,
            pull_request_url: $comment->resultRun?->pull_request_url,
        );
    }
}
