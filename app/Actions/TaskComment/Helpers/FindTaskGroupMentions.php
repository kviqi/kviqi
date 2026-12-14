<?php

namespace App\Actions\TaskComment\Helpers;

use App\Actions\Container\Helpers\ContainerViewer;
use App\Actions\Shared\Helpers\FindGroupMentions;
use App\Enums\ContainerVisibility;
use App\Enums\GroupMention;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The people a task comment tags through a group: `@everyone` is the container's members (the
 * whole stack for a container the stack can see), `@assignees` the task's assignees and
 * `@watchers` its stakeholders. Agents are left out: a group tag never starts one.
 */
class FindTaskGroupMentions
{
    public function __construct(
        private readonly FindGroupMentions $findGroupMentions,
        private readonly ContainerViewer $containerViewer,
    ) {}

    /**
     * @return array{groups: list<GroupMention>, users: Collection<int, User>}
     */
    public function handle(Task $task, string $body): array
    {
        $groups = array_values(array_filter(
            $this->findGroupMentions->handle($body),
            fn (GroupMention $group): bool => $group !== GroupMention::Channel,
        ));

        $users = collect($groups)
            ->flatMap(fn (GroupMention $group): Collection => $this->membersOf($task, $group))
            ->filter(fn (User $user): bool => $user->isPerson())
            ->unique('id')
            ->values();

        return ['groups' => $groups, 'users' => $users];
    }

    /**
     * @return Collection<int, User>
     */
    private function membersOf(Task $task, GroupMention $group): Collection
    {
        return match ($group) {
            GroupMention::Everyone => $this->everyone($task),
            GroupMention::Assignees => $task->assignees()->get(),
            GroupMention::Watchers => $task->stakeholders()->get(),
            GroupMention::Channel => collect(),
        };
    }

    /**
     * @return Collection<int, User>
     */
    private function everyone(Task $task): Collection
    {
        $task->loadMissing('container');

        return $task->container->visibility === ContainerVisibility::Stack
            ? User::query()
                ->where('stack_id', $task->container->stack_id)
                ->withoutIntegrations()
                ->get()
                ->filter(fn (User $user): bool => $this->containerViewer->allows($user, $task->container))
                ->values()
            : $task->container->users()->get();
    }
}
