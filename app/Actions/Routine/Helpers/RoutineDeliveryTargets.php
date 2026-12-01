<?php

namespace App\Actions\Routine\Helpers;

use App\Actions\Routine\Data\RoutineDeliveryData;
use App\Actions\Task\Helpers\ApplyVisibleTasksScope;
use App\Enums\RoutineDeliveryKind;
use App\Models\Conversation;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Names where routines' answers go, as one viewer may see them: the chats they are in and the
 * tasks they can see, in two queries for any number of routines; the addresses of an email
 * delivery; and the whole delivery in words for an approval card.
 */
class RoutineDeliveryTargets
{
    public function __construct(
        private readonly ApplyVisibleTasksScope $applyVisibleTasksScope,
    ) {}

    /**
     * The names of these deliveries' chats and tasks the viewer can see, for `name()`.
     *
     * @param  Collection<int, RoutineDeliveryData>  $deliveries
     * @return array{conversations: Collection<string, string|null>, tasks: Collection<string, string>}
     */
    public function names(Collection $deliveries, User $viewer): array
    {
        $conversationIds = $deliveries->where('kind', RoutineDeliveryKind::Channel)->pluck('conversation')->filter()->unique()->values();
        $taskIds = $deliveries->where('kind', RoutineDeliveryKind::Task)->pluck('task')->filter()->unique()->values();

        return [
            'conversations' => $conversationIds->isEmpty() ? collect() : Conversation::query()
                ->withoutGlobalScope('stack')
                ->whereIn('public_id', $conversationIds)
                ->withParticipant($viewer)
                ->pluck('title', 'public_id'),
            'tasks' => $taskIds->isEmpty() ? collect() : $this->applyVisibleTasksScope
                ->handle(Task::query()->whereIn('tasks.public_id', $taskIds), $viewer)
                ->pluck('tasks.title', 'tasks.public_id'),
        ];
    }

    /**
     * Where one delivery goes, named from `names()`: the chat's name, the task's title or the
     * email addresses, or null for the inbox, or a chat or task the viewer can't see.
     *
     * @param  array{conversations: Collection<string, string|null>, tasks: Collection<string, string>}  $names
     */
    public function name(RoutineDeliveryData $delivery, array $names): ?string
    {
        return match ($delivery->kind) {
            RoutineDeliveryKind::Inbox => null,
            RoutineDeliveryKind::Email => implode(', ', $delivery->addresses ?? []),
            RoutineDeliveryKind::Channel => $names['conversations']->get((string) $delivery->conversation),
            RoutineDeliveryKind::Task => $names['tasks']->get((string) $delivery->task),
        };
    }

    /**
     * One delivery in words, as the viewer may see it: "Your inbox", "The chat “launch”",
     * "Comments on “Task”" or "Email to a@x.dk (and your inbox)".
     */
    public function inWords(RoutineDeliveryData $delivery, User $viewer): string
    {
        $name = Str::squish((string) $this->name($delivery, $this->names(collect([$delivery]), $viewer)));

        return match ($delivery->kind) {
            RoutineDeliveryKind::Inbox => 'Your inbox',
            RoutineDeliveryKind::Channel => $name === '' ? 'A chat' : "The chat “{$name}”",
            RoutineDeliveryKind::Task => $name === '' ? 'Comments on a task' : "Comments on “{$name}”",
            RoutineDeliveryKind::Email => "Email to {$name} (and your inbox)",
        };
    }
}
