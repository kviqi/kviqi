<?php

namespace App\Actions\Task;

use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Actions\Task\Data\CreateTaskData;
use App\Actions\Task\Data\TaskData;
use App\Models\ConversationMessage;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CreateTaskFromMessage
{
    public function __construct(
        private readonly CreateTask $createTask,
        private readonly BroadcastConversationChange $broadcastConversationChange,
    ) {}

    /**
     * Make a task from a message in a conversation, any message, an agent's included. It is
     * created through `CreateTask`, so the container must be one the person can add tasks to,
     * and it links back to the message for the people in that conversation. Everyone in the
     * conversation is told to refresh its "Tasks from this chat".
     *
     * @param  ConversationMessage  $message  in a conversation the person takes part in, with its `conversation` loaded,
     *                                        as `ConversationMessagePolicy::createTask` checked
     *
     * @throws ValidationException when the container is not one the person can add tasks to
     */
    public function handle(User $user, ConversationMessage $message, CreateTaskData $data): TaskData
    {
        $task = $this->createTask->handle($user, $data, $message->id);

        $this->broadcastConversationChange->handle($message->conversation, BroadcastConversationChange::TASKS);

        return $task;
    }
}
