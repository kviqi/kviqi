<?php

namespace App\Actions\Todo;

use App\Actions\Realtime\BroadcastUserChange;
use App\Actions\Todo\Data\CreateTodoFromMessageData;
use App\Actions\Todo\Data\TodoData;
use App\Actions\Todo\Helpers\GenerateTodoPublicId;
use App\Models\ConversationMessage;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateTodoFromMessage
{
    /**
     * How long a title made from the message is, author included, before its ellipsis.
     */
    public const int TITLE_LENGTH = 80;

    public function __construct(
        private readonly GenerateTodoPublicId $generateTodoPublicId,
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * Make a personal todo from a conversation message, linked back to it: "Remind me later" with
     * only a reminder, or "Add to todos" with a title, note and reminder. The title defaults to
     * the author and the start of the message. It is not linked to the task the message is about,
     * so it never takes the place of the person's todo for that task. One open todo per message:
     * once that one is done, another can be made.
     *
     * @param  ConversationMessage  $message  with its `author` loaded
     *
     * @throws ValidationException when the person already has an open todo for this message
     */
    public function handle(User $user, ConversationMessage $message, CreateTodoFromMessageData $data): TodoData
    {
        if (
            Todo::query()
                ->where('conversation_message_id', $message->id)
                ->where('user_id', $user->id)
                ->whereNull('completed_at')
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'message' => ['You already have an open todo for this message.'],
            ]);
        }

        $title = $data->title !== null && trim($data->title) !== ''
            ? trim($data->title)
            : Str::limit("{$message->author->name}: ".Str::squish($message->body), self::TITLE_LENGTH);

        $todo = Todo::create([
            'public_id' => $this->generateTodoPublicId->handle(),
            'user_id' => $user->id,
            'conversation_message_id' => $message->id,
            'title' => $title,
            'description' => $data->description !== null && trim($data->description) !== '' ? $data->description : null,
            'remind_at' => $data->remind_at,
        ]);

        $this->broadcastUserChange->handle($user->id, 'todo', $todo->public_id);

        return TodoData::fromModel($todo->setRelation('conversationMessage', $message));
    }
}
