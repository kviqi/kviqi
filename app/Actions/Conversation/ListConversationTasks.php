<?php

namespace App\Actions\Conversation;

use App\Actions\Task\Data\TaskSummaryData;
use App\Actions\Task\Helpers\ApplyVisibleTasksScope;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;

class ListConversationTasks
{
    /**
     * How many tasks "Tasks from this chat" shows.
     */
    public const int LIMIT = 20;

    public function __construct(
        private readonly ApplyVisibleTasksScope $applyVisibleTasksScope,
    ) {}

    /**
     * The latest tasks made from messages in this conversation that the person can see, newest
     * first: made from a message by hand, or created by approving an agent's proposal there.
     * Tasks whose message was deleted lose their link, so they are no longer listed.
     *
     * @param  Conversation  $conversation  one the person takes part in, as its route binding checked
     * @return Collection<int, TaskSummaryData>
     */
    public function handle(User $user, Conversation $conversation): Collection
    {
        return $this->applyVisibleTasksScope
            ->handle(Task::query(), $user)
            ->whereIn('tasks.source_message_id', ConversationMessage::query()
                ->select('conversation_messages.id')
                ->where('conversation_messages.conversation_id', $conversation->id))
            ->with('status')
            ->orderByDesc('tasks.id')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Task $task): TaskSummaryData => TaskSummaryData::fromModel($task))
            ->values()
            ->toBase();
    }
}
