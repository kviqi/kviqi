<?php

namespace App\Mcp\Access;

use App\Actions\Container\Helpers\ApplyVisibleContainersScope;
use App\Actions\Task\Helpers\RestrictTasksToContainers;
use App\Actions\Task\Helpers\TaskPayloadWithinContainers;
use App\Enums\StackRole;
use App\Models\Container;
use App\Models\ProjectFile;
use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * What a kviqi MCP tool call may reach, and who it acts as. A tool written against this
 * works on both servers: on the agent gateway it is limited to the run (`RunGatewayContext`),
 * and on the personal server it is everything the signed-in person can see (`PersonToolAccess`).
 *
 * Every task and container a tool returns or changes goes through here, so a tool can't
 * reach past these limits by looking a record up itself.
 */
abstract class ToolAccess
{
    /**
     * @var list<int>|null
     */
    private ?array $allowedContainerIds = null;

    public function __construct(
        private readonly ApplyVisibleContainersScope $applyVisibleContainersScope,
        private readonly RestrictTasksToContainers $restrictTasksToContainers,
        private readonly TaskPayloadWithinContainers $taskPayloadWithinContainers,
    ) {}

    /**
     * Whether this call may use the tool with this name.
     */
    abstract public function grants(string $tool): bool;

    /**
     * Whether this call may use the tool of this class, beyond what `grants()` says by name.
     *
     * @param  class-string  $toolClass
     */
    public function grantsClass(string $toolClass): bool
    {
        return true;
    }

    /**
     * Whose visibility the call has: the person who started the run, or the signed-in person.
     * Always limited to their own stack.
     *
     * @throws AuthenticationException|AuthorizationException when nobody may see this workspace
     */
    abstract public function viewer(): User;

    /**
     * Who anything the call writes is by: the agent on the gateway, the person on the personal server.
     *
     * @throws AuthenticationException when nobody is signed in
     */
    abstract public function author(): User;

    /**
     * The containers this call may reach: the candidates, limited to those the viewer can
     * see, which also keeps them in the viewer's stack. Every tool checks against this one set.
     *
     * @return list<int>
     *
     * @throws AuthenticationException|AuthorizationException when nobody may see this workspace
     */
    public function allowedContainerIds(): array
    {
        return $this->allowedContainerIds ??= array_values($this->applyVisibleContainersScope
            ->handle($this->candidateContainers(), $this->viewer())
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }

    /**
     * Work the containers out again on next use, after the call starts acting for someone else.
     */
    protected function forgetAllowedContainers(): void
    {
        $this->allowedContainerIds = null;
    }

    /**
     * The containers this call could reach before the viewer's visibility is applied.
     *
     * @return Builder<Container>
     *
     * @throws AuthenticationException|AuthorizationException when nobody may see this workspace
     */
    abstract protected function candidateContainers(): Builder;

    /**
     * Whether this call may write on a task it can reach, such as commenting on it.
     */
    abstract protected function canWriteOn(Task $task): bool;

    /**
     * Tasks this call may reach: their main container or a secondary placement is allowed.
     *
     * @return Builder<Task>
     */
    public function reachableTasks(): Builder
    {
        return $this->restrictTasksToContainers->query(Task::query(), $this->allowedContainerIds());
    }

    /**
     * A task this call may reach.
     *
     * @throws AuthorizationException when there is none, so its existence is not revealed
     */
    public function task(string $publicId): Task
    {
        return $this->reachableTasks()->where('public_id', $publicId)->first()
            ?? throw $this->notVisible('task', $publicId);
    }

    /**
     * A task this call may write on.
     *
     * @throws AuthorizationException with the same message as an unreachable task
     */
    public function writableTask(string $publicId): Task
    {
        $task = $this->task($publicId);

        return $this->canWriteOn($task) ? $task : throw $this->notVisible('task', $publicId);
    }

    /**
     * Tasks this call may write on, by public id, read in one query.
     *
     * @param  list<string>  $publicIds
     * @return Collection<string, Task>
     *
     * @throws AuthorizationException naming the first one it may not write on, as `writableTask()` does
     */
    public function writableTasks(array $publicIds): Collection
    {
        $tasks = $this->reachableTasks()->whereIn('public_id', $publicIds)->get()->keyBy('public_id');

        foreach ($publicIds as $publicId) {
            $task = $tasks->get($publicId);

            if ($task === null || ! $this->canWriteOn($task)) {
                throw $this->notVisible('task', $publicId);
            }
        }

        return $tasks;
    }

    /**
     * A container this call may reach.
     *
     * @throws AuthorizationException when there is none, so its existence is not revealed
     */
    public function container(string $publicId): Container
    {
        return Container::query()
            ->withoutGlobalScope('stack')
            ->where('public_id', $publicId)
            ->whereIn('id', $this->allowedContainerIds())
            ->first()
            ?? throw $this->notVisible('container', $publicId);
    }

    /**
     * A file on a project this call may reach.
     *
     * @throws AuthorizationException when there is none, so its existence is not revealed
     */
    public function projectFile(string $publicId): ProjectFile
    {
        return ProjectFile::query()
            ->withoutGlobalScope('stack')
            ->where('public_id', $publicId)
            ->whereIn('container_id', $this->allowedContainerIds())
            ->first()
            ?? throw $this->notVisible('file', $publicId);
    }

    /**
     * The task as this call may see it. Every tool that returns a task goes through here.
     *
     * @return array<string, mixed>
     */
    public function taskPayload(Task $task): array
    {
        return $this->taskPayloads(new Collection([$task]))[0];
    }

    /**
     * @param  Collection<int, Task>  $tasks  tasks this call may reach
     * @return list<array<string, mixed>>
     */
    public function taskPayloads(Collection $tasks): array
    {
        return $this->taskPayloadWithinContainers->handle($tasks, $this->allowedContainerIds());
    }

    /**
     * The user, with a platform admin's bypass swapped for a stack admin's view, so the call
     * can't reach other stacks. The swapped fields are marked unchanged, so saving the copy
     * never writes them.
     */
    public static function withinOwnStack(User $user): User
    {
        if (! $user->is_admin) {
            return $user;
        }

        return (clone $user)
            ->forceFill(['is_admin' => false, 'stack_role' => StackRole::Admin])
            ->syncOriginalAttributes(['is_admin', 'stack_role']);
    }

    /**
     * Who the "not visible" errors are about, such as "this run".
     */
    abstract protected function audience(): string;

    protected function notVisible(string $kind, string $publicId): AuthorizationException
    {
        return new AuthorizationException("No {$kind} {$publicId} is visible to {$this->audience()}.");
    }
}
