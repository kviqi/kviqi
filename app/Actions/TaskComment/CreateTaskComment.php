<?php

namespace App\Actions\TaskComment;

use App\Actions\Activity\Helpers\NotifyActivity;
use App\Actions\AgentQuestion\Helpers\ResumeAskedAgent;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\TaskComment\Data\CreateTaskCommentData;
use App\Actions\TaskComment\Data\TaskCommentData;
use App\Actions\TaskComment\Helpers\EnsureCommentThreadDepth;
use App\Actions\TaskComment\Helpers\FindTaskGroupMentions;
use App\Actions\TaskComment\Helpers\GenerateTaskCommentPublicId;
use App\Actions\TaskComment\Helpers\ParseTaskCommentMentions;
use App\Actions\TaskComment\Helpers\StartMentionedAgents;
use App\Enums\ActivityKind;
use App\Enums\GroupMention;
use App\Enums\TaskCommentAgentKind;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateTaskComment
{
    public function __construct(
        private readonly GenerateTaskCommentPublicId $generateTaskCommentPublicId,
        private readonly EnsureCommentThreadDepth $ensureCommentThreadDepth,
        private readonly ParseTaskCommentMentions $parseTaskCommentMentions,
        private readonly StartMentionedAgents $startMentionedAgents,
        private readonly BroadcastStackChange $broadcastStackChange,
        private readonly NotifyActivity $notifyActivity,
        private readonly FindTaskGroupMentions $findTaskGroupMentions,
        private readonly ResumeAskedAgent $resumeAskedAgent,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(User $user, Task $task, CreateTaskCommentData $data): TaskCommentData
    {
        return TaskCommentData::fromModel(
            $this->create($user, $task, $data)->fresh(['user', 'parent', 'mentions.mentionedUser', 'reactions']),
            $user,
            collect(),
        );
    }

    /**
     * Post the comment and return it. `$agentKind` marks an agent's comment, such as the question
     * it asks with `ask_on_task`; people's comments never have one.
     *
     * @throws ValidationException
     */
    public function create(User $user, Task $task, CreateTaskCommentData $data, ?TaskCommentAgentKind $agentKind = null): TaskComment
    {
        $parent = $this->ensureCommentThreadDepth->handle($task, $data->parent_public_id);
        $mentionedUsers = $this->parseTaskCommentMentions->handle(
            $task,
            $data->body,
            $data->mentioned_user_emails,
        );

        $comment = DB::transaction(function () use ($user, $task, $data, $parent, $mentionedUsers, $agentKind): TaskComment {
            $comment = TaskComment::create([
                'public_id' => $this->generateTaskCommentPublicId->handle(),
                'task_id' => $task->id,
                'user_id' => $user->id,
                'parent_id' => $parent?->id,
                'body' => $data->body,
                'agent_kind' => $agentKind,
            ]);

            $this->parseTaskCommentMentions->sync($comment, $mentionedUsers);
            $this->startMentionedAgents->handle($user, $task, $comment, $mentionedUsers);
            $this->resumeAskedAgent->handle($user, $task, $comment, $mentionedUsers);

            return $comment;
        });

        $this->broadcastStackChange->forUser($user, 'comment', $comment->public_id, ['task_public_id' => $task->public_id]);
        $this->notify($user, $task, $comment, $parent, $mentionedUsers);

        return $comment;
    }

    /**
     * Tell the people tagged in the comment, and, for a reply, the others in its thread:
     * whoever wrote the comment it answers and the earlier replies. Someone tagged hears
     * only that they were tagged. A group tag (`@everyone`, `@assignees`, `@watchers`) tags each
     * person in the group, unless they were tagged by name too.
     *
     * @param  Collection<int, User>  $mentionedUsers
     */
    private function notify(User $author, Task $task, TaskComment $comment, ?TaskComment $parent, Collection $mentionedUsers): void
    {
        $this->notifyActivity->handle($mentionedUsers, $author, ActivityKind::Mentioned, $task, "{$author->name} mentioned you on {$task->title}", $comment->body);

        ['groups' => $groups, 'users' => $groupUsers] = $this->findTaskGroupMentions->handle($task, $comment->body);
        $groupUsers = $groupUsers->whereNotIn('id', $mentionedUsers->pluck('id')->all())->values();

        if ($groups !== []) {
            $groupTags = implode(', ', array_map(fn (GroupMention $group): string => '@'.$group->value, $groups));
            $this->notifyActivity->handle($groupUsers, $author, ActivityKind::Mentioned, $task, "{$author->name} mentioned {$groupTags} on {$task->title}", $comment->body);
        }

        if ($parent === null) {
            return;
        }

        $threadPeople = User::query()
            ->whereIn('id', TaskComment::query()
                ->where(fn ($thread) => $thread->whereKey($parent->id)->orWhere('parent_id', $parent->id))
                ->select('user_id'))
            ->whereKeyNot([...$mentionedUsers->pluck('id')->all(), ...$groupUsers->pluck('id')->all()])
            ->get();

        $this->notifyActivity->handle($threadPeople, $author, ActivityKind::Replied, $task, "{$author->name} replied on {$task->title}", $comment->body);
    }
}
