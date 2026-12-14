<?php

namespace App\Actions\TaskComment\Helpers;

use App\Actions\Shared\Helpers\FindTypedMentions;
use App\Actions\Task\Helpers\ResolveTaskViewContainer;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ParseTaskCommentMentions
{
    public function __construct(
        private readonly FindTypedMentions $findTypedMentions,
        private readonly ResolveTaskViewContainer $resolveTaskViewContainer,
    ) {}

    /**
     * Resolve mentionable stack users from explicit emails and best-effort @Name tokens. Connected
     * tools are never mentionable.
     *
     * @param  list<string>|null  $mentionedUserEmails
     * @return Collection<int, User>
     *
     * @throws ValidationException
     */
    public function handle(Task $task, string $body, ?array $mentionedUserEmails = null): Collection
    {
        $task->loadMissing('container');

        $stackId = $task->container->stack_id;

        // A guest who can't see the task can't be mentioned on it, so they aren't told about it.
        $stackUsers = User::query()
            ->where('stack_id', $stackId)
            ->withoutIntegrations()
            ->get()
            ->filter(fn (User $user): bool => $user->seesWholeStack()
                || $this->resolveTaskViewContainer->find($task, $user) !== null)
            ->values();

        $resolved = collect();

        foreach ($mentionedUserEmails ?? [] as $email) {
            $normalized = mb_strtolower(trim($email));
            $user = $stackUsers->first(
                fn (User $candidate): bool => mb_strtolower($candidate->email) === $normalized,
            );

            if ($user === null) {
                throw ValidationException::withMessages([
                    'mentioned_user_emails' => ["The mentioned user [{$email}] is not in this stack."],
                ]);
            }

            $resolved->put($user->id, $user);
        }

        foreach ($this->findTypedMentions->handle($body, $stackUsers) as $user) {
            $resolved->put($user->id, $user);
        }

        return $resolved->values();
    }

    /**
     * Sync mention rows for a comment to the resolved user set.
     *
     * @param  Collection<int, User>  $users
     */
    public function sync(TaskComment $comment, Collection $users): void
    {
        $userIds = $users->pluck('id')->unique()->values()->all();

        $comment->mentions()
            ->whereNotIn('mentioned_user_id', $userIds)
            ->delete();

        $existingIds = $comment->mentions()->pluck('mentioned_user_id')->all();

        foreach ($userIds as $userId) {
            if (in_array($userId, $existingIds, true)) {
                continue;
            }

            $comment->mentions()->create([
                'mentioned_user_id' => $userId,
            ]);
        }
    }
}
