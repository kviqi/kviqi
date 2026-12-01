<?php

namespace App\Actions\Container;

use App\Actions\Container\Data\ProjectActivityData;
use App\Actions\Task\Data\TaskAssigneeData;
use App\Actions\Task\Helpers\RestrictTasksToContainers;
use App\Enums\StatusType;
use App\Enums\TaskActivityEvent;
use App\Models\Container;
use App\Models\ProjectFile;
use App\Models\ProjectNote;
use App\Models\TaskActivityLog;
use App\Models\TaskComment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Spatie\LaravelData\DataCollection;

class ListProjectActivity
{
    /** How many recent changes the overview lists. */
    public const int MAX_ACTIVITY = 10;

    /** How much of a note the feed shows. */
    public const int NOTE_EXCERPT_LENGTH = 120;

    public function __construct(
        private readonly RestrictTasksToContainers $restrictTasksToContainers,
    ) {}

    /**
     * What changed lately on the project, newest first: tasks made, moved to
     * another status and commented on, notes posted on its notice board, and
     * files added.
     * Later sources, such as files and chat, add their own kinds here.
     *
     * @return DataCollection<int, ProjectActivityData>
     */
    public function handle(Container $container): DataCollection
    {
        $inProject = fn (Builder $task): Builder => $this->restrictTasksToContainers->query($task, [$container->id]);

        $changes = TaskActivityLog::query()
            ->with(['user', 'onBehalfOf', 'task:id,public_id,title'])
            ->whereIn('event', [TaskActivityEvent::Created, TaskActivityEvent::StatusChanged])
            ->whereHas('task', $inProject)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::MAX_ACTIVITY)
            ->get()
            ->map(function (TaskActivityLog $log): ProjectActivityData {
                $isCreated = $log->event === TaskActivityEvent::Created;

                return new ProjectActivityData(
                    kind: $isCreated ? 'created' : 'status_changed',
                    actor: $log->user === null ? null : TaskAssigneeData::fromModel($log->user),
                    subject_kind: 'task',
                    subject_public_id: $log->task->public_id,
                    subject_label: $log->task->title,
                    at: $log->created_at?->toIso8601String() ?? '',
                    status_name: $isCreated ? null : $log->to_status_name,
                    status_type: $isCreated ? null : StatusType::tryFrom((string) $log->to_status_type),
                    on_behalf_of: $log->onBehalfOf === null ? null : TaskAssigneeData::fromModel($log->onBehalfOf),
                );
            });

        $comments = TaskComment::query()
            ->with(['user', 'task:id,public_id,title'])
            ->whereHas('task', $inProject)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::MAX_ACTIVITY)
            ->get()
            ->map(fn (TaskComment $comment): ProjectActivityData => new ProjectActivityData(
                kind: 'commented',
                actor: TaskAssigneeData::fromModel($comment->user),
                subject_kind: 'task',
                subject_public_id: $comment->task->public_id,
                subject_label: $comment->task->title,
                at: $comment->created_at->toIso8601String(),
            ));

        $notes = ProjectNote::query()
            ->with('user')
            ->where('container_id', $container->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::MAX_ACTIVITY)
            ->get()
            ->map(fn (ProjectNote $note): ProjectActivityData => new ProjectActivityData(
                kind: 'noted',
                actor: TaskAssigneeData::fromModel($note->user),
                subject_kind: 'note',
                subject_public_id: $note->public_id,
                subject_label: Str::limit($note->body, self::NOTE_EXCERPT_LENGTH),
                at: $note->created_at->toIso8601String(),
            ));

        $files = ProjectFile::query()
            ->withoutGlobalScope('stack')
            ->with('uploader')
            ->where('container_id', $container->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::MAX_ACTIVITY)
            ->get()
            ->map(fn (ProjectFile $file): ProjectActivityData => new ProjectActivityData(
                kind: 'added_file',
                actor: $file->uploader === null ? null : TaskAssigneeData::fromModel($file->uploader),
                subject_kind: 'file',
                subject_public_id: $file->public_id,
                subject_label: $file->name,
                at: $file->created_at->toIso8601String(),
            ));

        return ProjectActivityData::collect(
            $changes->concat($comments)->concat($notes)->concat($files)->sortByDesc('at')->take(self::MAX_ACTIVITY)->values(),
            DataCollection::class,
        );
    }
}
