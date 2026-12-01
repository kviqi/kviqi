<?php

namespace App\Actions\ProjectFile;

use App\Actions\Container\Helpers\ApplyVisibleContainersScope;
use App\Actions\ProjectFile\Data\ListProjectFilesData;
use App\Actions\ProjectFile\Data\ProjectFileData;
use App\Models\Container;
use App\Models\ProjectFile;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ListProjectFiles
{
    /**
     * The most files one list gives.
     */
    public const int MAX_FILES = 500;

    public function __construct(
        private readonly ApplyVisibleContainersScope $applyVisibleContainersScope,
    ) {}

    /**
     * A project's files, newest first, by part of their name or only those added on tasks.
     * Callers check the person can see the project.
     *
     * @return Collection<int, ProjectFileData>
     */
    public function handle(Container $container, User $viewer, ?ListProjectFilesData $filters = null): Collection
    {
        return $this->list(
            ProjectFile::query()
                ->withoutGlobalScope('stack')
                ->where('container_id', $container->id)
                ->when(filled($filters?->name), fn (Builder $files) => $files->whereLike('name', '%'.$filters->name.'%'))
                ->when($filters?->attached_to_tasks, fn (Builder $files) => $files->whereNotNull('task_id')),
            $viewer,
        );
    }

    /**
     * The files added on a task or its comments, oldest first, for the task sheet; each says
     * which comment, if any. A task can be in several projects, and its files in any of them, so
     * only those in projects the person can see are listed. Callers check they can see the task.
     *
     * @return Collection<int, ProjectFileData>
     */
    public function forTask(Task $task, User $viewer): Collection
    {
        return $this->list(
            ProjectFile::query()
                ->withoutGlobalScope('stack')
                ->where('task_id', $task->id)
                ->whereIn('container_id', $this->applyVisibleContainersScope->handle(Container::query()->withoutGlobalScope('stack'), $viewer)->select('containers.id')),
            $viewer,
            newestFirst: false,
        );
    }

    /**
     * @param  Builder<ProjectFile>  $files
     * @return Collection<int, ProjectFileData>
     */
    private function list(Builder $files, User $viewer, bool $newestFirst = true): Collection
    {
        return $files
            ->with(ProjectFileData::relations())
            ->orderBy('created_at', $newestFirst ? 'desc' : 'asc')
            ->orderBy('id', $newestFirst ? 'desc' : 'asc')
            ->limit(self::MAX_FILES)
            ->get()
            ->map(fn (ProjectFile $file): ProjectFileData => ProjectFileData::fromModel($file, $viewer));
    }
}
