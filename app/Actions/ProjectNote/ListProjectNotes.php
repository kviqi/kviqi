<?php

namespace App\Actions\ProjectNote;

use App\Actions\ProjectNote\Data\ProjectNoteBoardData;
use App\Actions\ProjectNote\Data\ProjectNoteData;
use App\Models\Container;
use App\Models\ProjectNote;
use App\Models\User;
use Spatie\LaravelData\DataCollection;

class ListProjectNotes
{
    /**
     * A project's notes as `viewer` sees them: pinned ones first, newest
     * pinned on top, then the rest newest first. `limit` keeps the first few,
     * as on the overview.
     *
     * @return DataCollection<int, ProjectNoteData>
     */
    public function handle(Container $container, User $viewer, ?int $limit = null): DataCollection
    {
        $notes = ProjectNote::query()
            ->with(['user', 'reactions'])
            ->where('container_id', $container->id)
            ->orderByRaw('pinned_at IS NULL')
            ->orderByDesc('pinned_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->when($limit !== null, fn ($query) => $query->limit($limit))
            ->get()
            ->map(fn (ProjectNote $note): ProjectNoteData => ProjectNoteData::fromModel(
                $note->setRelation('container', $container),
                $viewer,
            ));

        return ProjectNoteData::collect($notes, DataCollection::class);
    }

    /**
     * A project's notice board: every pinned note, newest pinned first, then
     * the `latest` newest of the rest, and whether there are older ones.
     */
    public function board(Container $container, User $viewer, int $latest): ProjectNoteBoardData
    {
        $query = fn () => ProjectNote::query()->with(['user', 'reactions'])->where('container_id', $container->id);
        $present = fn (ProjectNote $note): ProjectNoteData => ProjectNoteData::fromModel(
            $note->setRelation('container', $container),
            $viewer,
        );

        $pinned = $query()->whereNotNull('pinned_at')->orderByDesc('pinned_at')->orderByDesc('id')->get();
        $rest = $query()->whereNull('pinned_at')->orderByDesc('created_at')->orderByDesc('id')->limit($latest + 1)->get();

        return new ProjectNoteBoardData(
            pinned: ProjectNoteData::collect($pinned->map($present), DataCollection::class),
            latest: ProjectNoteData::collect($rest->take($latest)->map($present), DataCollection::class),
            has_older: $rest->count() > $latest,
        );
    }
}
