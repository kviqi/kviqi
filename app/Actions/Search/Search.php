<?php

namespace App\Actions\Search;

use App\Actions\Container\Helpers\ApplyVisibleContainersScope;
use App\Actions\Container\Helpers\VisibleContainerIds;
use App\Actions\Search\Data\SearchHitData;
use App\Actions\Search\Data\SearchQueryData;
use App\Actions\Search\Data\SearchResultsData;
use App\Actions\Search\Data\SearchTasksQueryData;
use App\Actions\Search\Helpers\TruncateSearchText;
use App\Actions\Task\Helpers\ApplyVisibleTasksScope;
use App\Actions\Task\Helpers\RestrictTasksToContainers;
use App\Enums\SearchHitType;
use App\Models\Container;
use App\Models\ProjectNote;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\LaravelData\DataCollection;

class Search
{
    private const int PerTypeLimit = 8;

    private const int MinQueryLength = 3;

    public function __construct(
        private readonly ApplyVisibleTasksScope $applyVisibleTasksScope,
        private readonly ApplyVisibleContainersScope $applyVisibleContainersScope,
        private readonly TruncateSearchText $truncateSearchText,
        private readonly RestrictTasksToContainers $restrictTasksToContainers,
        private readonly VisibleContainerIds $visibleContainerIds,
    ) {}

    /**
     * Search tasks, containers, comments, notice board notes, and todos visible to the user.
     */
    public function handle(User $user, SearchQueryData $data): SearchResultsData
    {
        return $this->search($user, $data, null);
    }

    /**
     * Search tasks, containers, and comments visible to the user, only inside these
     * containers, naming only containers in the set. Todos are a person's own notes,
     * so they are never searched here. The user's visibility scopes still apply as a
     * deliberate second check, even when the set should already be within them.
     *
     * @param  list<int>  $containerIds
     */
    public function handleWithin(User $user, SearchQueryData $data, array $containerIds): SearchResultsData
    {
        return $this->search($user, $data, $containerIds);
    }

    /**
     * Search only tasks visible to the user, inside one container of their own stack when its
     * public id is given. A container the user can't see finds nothing.
     *
     * @return Collection<int, SearchHitData>
     */
    public function tasks(User $user, SearchTasksQueryData $data): Collection
    {
        $query = trim((string) $data->q);

        if (mb_strlen($query) < self::MinQueryLength) {
            return collect();
        }

        if ($data->container === null) {
            return $this->searchTasks($user, $query, null, $this->visibleContainerIds->handle($user));
        }

        $containerId = $this->applyVisibleContainersScope
            ->handle(Container::query()->withoutGlobalScope('stack'), $user)
            ->where('containers.stack_id', $user->stack_id)
            ->where('containers.public_id', $data->container)
            ->value('containers.id');

        return $containerId === null
            ? collect()
            : $this->searchTasks($user, $query, [(int) $containerId], [(int) $containerId]);
    }

    /**
     * @param  list<int>|null  $containerIds  null searches everything the user can see, todos included
     */
    private function search(User $user, SearchQueryData $data, ?array $containerIds): SearchResultsData
    {
        $query = trim((string) $data->q);

        if (mb_strlen($query) < self::MinQueryLength) {
            return SearchResultsData::emptyResults();
        }

        $shownContainerIds = $containerIds ?? $this->visibleContainerIds->handle($user);

        return new SearchResultsData(
            tasks: SearchHitData::collect($this->searchTasks($user, $query, $containerIds, $shownContainerIds), DataCollection::class),
            containers: SearchHitData::collect($this->searchContainers($user, $query, $containerIds), DataCollection::class),
            comments: SearchHitData::collect($this->searchComments($user, $query, $containerIds, $shownContainerIds), DataCollection::class),
            notes: SearchHitData::collect($this->searchNotes($query, $containerIds ?? $shownContainerIds), DataCollection::class),
            todos: SearchHitData::collect($containerIds === null ? $this->searchTodos($user, $query, $shownContainerIds) : [], DataCollection::class),
        );
    }

    /**
     * @param  list<int>|null  $containerIds
     * @param  list<int>|null  $shownContainerIds  containers a hit may name; null means any
     * @return Collection<int, SearchHitData>
     */
    private function searchTasks(User $user, string $query, ?array $containerIds, ?array $shownContainerIds): Collection
    {
        return Task::search($query)
            ->take(self::PerTypeLimit)
            ->query(function (Builder $builder) use ($user, $containerIds, $shownContainerIds): void {
                $this->applyVisibleTasksScope->handle($builder, $user);

                if ($containerIds !== null) {
                    $this->restrictTasksToContainers->query($builder, $containerIds);
                }

                $builder->with($this->restrictTasksToContainers->eagerLoads($shownContainerIds));
            })
            ->get()
            ->map(function (Task $task) use ($shownContainerIds): SearchHitData {
                $container = $this->restrictTasksToContainers->container($task, $shownContainerIds);

                return new SearchHitData(
                    type: SearchHitType::Task,
                    public_id: $task->public_id,
                    title: $task->title,
                    subtitle: $container?->name,
                    task_public_id: null,
                    container_public_id: $container?->public_id,
                    is_completed: null,
                    snippet: $this->truncateSearchText->handle($task->description),
                );
            });
    }

    /**
     * @param  list<int>|null  $containerIds
     * @return Collection<int, SearchHitData>
     */
    private function searchContainers(User $user, string $query, ?array $containerIds): Collection
    {
        return Container::search($query)
            ->take(self::PerTypeLimit)
            ->query(function (Builder $builder) use ($user, $containerIds): void {
                $this->applyVisibleContainersScope->handle($builder, $user);

                if ($containerIds !== null) {
                    $builder->whereIn('containers.id', $containerIds);
                }
            })
            ->get()
            ->map(fn (Container $container) => new SearchHitData(
                type: SearchHitType::Container,
                public_id: $container->public_id,
                title: $container->name,
                subtitle: $this->truncateSearchText->handle($container->description),
                task_public_id: null,
                container_public_id: $container->public_id,
                is_completed: null,
                snippet: $this->truncateSearchText->handle($container->description),
            ));
    }

    /**
     * @param  list<int>|null  $containerIds
     * @param  list<int>|null  $shownContainerIds  containers a hit may name; null means any
     * @return Collection<int, SearchHitData>
     */
    private function searchComments(User $user, string $query, ?array $containerIds, ?array $shownContainerIds): Collection
    {
        $visibleTaskIds = $this->applyVisibleTasksScope->handle(Task::query()->select('tasks.id'), $user);

        if ($containerIds !== null) {
            $this->restrictTasksToContainers->query($visibleTaskIds, $containerIds);
        }

        return TaskComment::search($query)
            ->take(self::PerTypeLimit)
            ->query(function (Builder $builder) use ($visibleTaskIds, $shownContainerIds): void {
                $builder
                    ->with($this->restrictTasksToContainers->eagerLoads($shownContainerIds, 'task.'))
                    ->whereIn('task_id', $visibleTaskIds);
            })
            ->get()
            ->filter(fn (TaskComment $comment) => $comment->task !== null)
            ->map(function (TaskComment $comment) use ($shownContainerIds): SearchHitData {
                $snippet = $this->truncateSearchText->handle($comment->body);
                $taskTitle = $comment->task->title;

                return new SearchHitData(
                    type: SearchHitType::Comment,
                    public_id: $comment->public_id,
                    title: $snippet ?? "Comment on {$taskTitle}",
                    subtitle: $taskTitle,
                    task_public_id: $comment->task->public_id,
                    container_public_id: $this->restrictTasksToContainers->container($comment->task, $shownContainerIds)?->public_id,
                    is_completed: null,
                    snippet: $snippet,
                );
            });
    }

    /**
     * Notes on the notice boards of these projects.
     *
     * @param  list<int>|null  $containerIds  the containers to search; null means any the user's stack has
     * @return Collection<int, SearchHitData>
     */
    private function searchNotes(string $query, ?array $containerIds): Collection
    {
        return ProjectNote::search($query)
            ->take(self::PerTypeLimit)
            ->query(fn (Builder $builder) => $builder
                ->with('container')
                ->when($containerIds !== null, fn (Builder $notes) => $notes->whereIn('container_id', $containerIds)))
            ->get()
            ->filter(fn (ProjectNote $note) => $note->container !== null)
            ->map(function (ProjectNote $note): SearchHitData {
                $snippet = $this->truncateSearchText->handle($note->body);

                return new SearchHitData(
                    type: SearchHitType::Note,
                    public_id: $note->public_id,
                    title: $snippet ?? "Note on {$note->container->name}",
                    subtitle: $note->container->name,
                    task_public_id: null,
                    container_public_id: $note->container->public_id,
                    is_completed: null,
                    snippet: $snippet,
                );
            })
            ->values();
    }

    /**
     * @param  list<int>|null  $shownContainerIds  containers a hit may name; null means any
     * @return Collection<int, SearchHitData>
     */
    private function searchTodos(User $user, string $query, ?array $shownContainerIds): Collection
    {
        return Todo::search($query)
            ->take(self::PerTypeLimit)
            ->query(function (Builder $builder) use ($user, $shownContainerIds): void {
                if (! $user->is_admin) {
                    $builder->where('user_id', $user->id);
                }

                $builder->with($this->restrictTasksToContainers->eagerLoads($shownContainerIds, 'task.'));
            })
            ->get()
            ->map(fn (Todo $todo): SearchHitData => new SearchHitData(
                type: SearchHitType::Todo,
                public_id: $todo->public_id,
                title: $todo->title,
                subtitle: $this->truncateSearchText->handle($todo->description),
                task_public_id: $todo->task?->public_id,
                container_public_id: $todo->task === null ? null : $this->restrictTasksToContainers->container($todo->task, $shownContainerIds)?->public_id,
                is_completed: $todo->isCompleted(),
                snippet: $this->truncateSearchText->handle($todo->description),
            ));
    }
}
