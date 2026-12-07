<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Data\StartTasksChatData;
use App\Actions\Conversation\Data\UpdateChatTasksData;
use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Actions\Conversation\Helpers\FindVisibleChatTasks;
use App\Actions\Task\Data\TaskSummaryData;
use App\Actions\Task\Helpers\ApplyVisibleTasksScope;
use App\Mcp\Access\ToolAccess;
use App\Models\Conversation;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateChatTasks
{
    public function __construct(
        private readonly FindVisibleChatTasks $findVisibleChatTasks,
        private readonly ListAttachedTasks $listAttachedTasks,
        private readonly BroadcastConversationChange $broadcastConversationChange,
        private readonly ApplyVisibleTasksScope $applyVisibleTasksScope,
    ) {}

    /**
     * Change the tasks a chat is about (`Conversation::attachedTasks()`): take away those in
     * `remove`, then add those in `add`, which must all be tasks the person can see in their own
     * stack. Adding a task already there, or taking away one that isn't, changes nothing. The
     * agent's next run in the chat sees the tasks as they are now. At most
     * `StartTasksChatData::MAX_TASKS` tasks the person can see stay attached; going over changes
     * nothing. Tasks they can no longer see don't count, since they can't see them to take them away.
     *
     * @param  Conversation  $conversation  a chat the person started
     * @return Collection<int, TaskSummaryData> the chat's tasks the person can see now, as `ListAttachedTasks` gives them
     *
     * @throws ValidationException when a task to add is not visible to the person, or there would be too many
     */
    public function handle(User $person, Conversation $conversation, UpdateChatTasksData $data): Collection
    {
        $addIds = $this->findVisibleChatTasks->handle($person, $data->add, 'add')->modelKeys();

        DB::transaction(function () use ($person, $conversation, $data, $addIds): void {
            Conversation::query()->withoutGlobalScope('stack')->whereKey($conversation->id)->lockForUpdate()->first(['id']);

            $removeIds = $data->remove === [] ? [] : $conversation->attachedTasks()
                ->withTrashed()
                ->whereIn('tasks.public_id', $data->remove)
                ->pluck('tasks.id')
                ->all();

            if ($removeIds !== []) {
                $conversation->attachedTasks()->detach($removeIds);
            }

            if ($addIds !== []) {
                $conversation->attachedTasks()->syncWithoutDetaching($addIds);
            }

            if ($this->countVisibleAttachedTasks($person, $conversation) > StartTasksChatData::MAX_TASKS) {
                throw ValidationException::withMessages([
                    'add' => ['A chat can be about at most '.StartTasksChatData::MAX_TASKS.' tasks.'],
                ]);
            }
        });

        $this->broadcastConversationChange->toPeople($conversation, [(int) $person->id], BroadcastConversationChange::ATTACHED_TASKS);

        return $this->listAttachedTasks->handle($person, $conversation);
    }

    /**
     * How many of the chat's tasks the person can see in their own stack, as `FindVisibleChatTasks`
     * finds the tasks they add.
     */
    private function countVisibleAttachedTasks(User $person, Conversation $conversation): int
    {
        return $this->applyVisibleTasksScope
            ->handle(Task::query(), ToolAccess::withinOwnStack($person))
            ->whereIn('tasks.id', $conversation->attachedTasks()->select('tasks.id'))
            ->count();
    }
}
