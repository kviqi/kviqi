<?php

namespace App\Actions\TaskComment\Helpers;

use App\Actions\AgentRun\CreateAgentRun;
use App\Actions\AgentRun\Data\CreateAgentRunData;
use App\Models\AiAgent;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StartMentionedAgents
{
    /**
     * What any agent is asked to do when someone tags it in a comment.
     */
    public const string PROMPT = 'You were tagged in the last comment of this thread. Answer it.';

    public function __construct(
        private readonly CreateAgentRun $createAgentRun,
    ) {}

    /**
     * Ask each of the author's own agents tagged in the comment to answer it, once the
     * comment is committed. An agent answers a comment once, however often it is edited. One
     * planning the task answers with a planning run (`QueueAgentRun::onTask()`).
     *
     * @param  Collection<int, User>  $mentionedUsers
     */
    public function handle(User $author, Task $task, TaskComment $comment, Collection $mentionedUsers): void
    {
        $agentUserIds = $mentionedUsers->filter(fn (User $user): bool => $user->isAgent())->pluck('id');

        if ($agentUserIds->isEmpty()) {
            return;
        }

        DB::afterCommit(function () use ($author, $task, $comment, $agentUserIds): void {
            AiAgent::query()
                ->usableBy($author)
                ->whereIn('user_id', $agentUserIds)
                ->whereDoesntHave('runs', fn ($runs) => $runs->where('comment_id', $comment->id))
                ->get()
                ->each(fn (AiAgent $agent) => $this->createAgentRun->handle($author, $task, CreateAgentRunData::from([
                    'agent_public_id' => $agent->public_id,
                    'prompt' => self::PROMPT,
                ]), $comment));
        });
    }
}
