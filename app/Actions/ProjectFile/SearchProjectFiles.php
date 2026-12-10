<?php

namespace App\Actions\ProjectFile;

use App\Actions\Container\Helpers\ApplyVisibleContainersScope;
use App\Actions\ProjectFile\Data\ProjectFileSearchHitData;
use App\Enums\ProjectFileStatus;
use App\Models\Container;
use App\Models\ProjectFileChunk;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Word search in project files' text. Each part of a file is searched with its context line
 * (its file's name, summary and heading). On Postgres it is full-text search with the `simple`
 * configuration, since files are in Danish and English, ranked; elsewhere, such as SQLite in
 * tests, every word must appear, newest files first.
 */
class SearchProjectFiles
{
    /**
     * The most hits one search gives.
     */
    public const int MAX_HITS = 10;

    /**
     * How much of a part a hit shows around the first word found.
     */
    public const int SNIPPET_CHARACTERS = 300;

    public function __construct(
        private readonly ApplyVisibleContainersScope $applyVisibleContainersScope,
    ) {}

    /**
     * Search the files of the projects the person can see, or of one of them by its public id.
     *
     * @return Collection<int, ProjectFileSearchHitData>
     *
     * @throws ModelNotFoundException when they can't see that project
     */
    public function forViewer(User $viewer, string $query, ?string $containerPublicId = null): Collection
    {
        $containerIds = $this->applyVisibleContainersScope->handle(Container::query()->withoutGlobalScope('stack'), $viewer)
            ->when($containerPublicId !== null, fn (Builder $containers) => $containers->where('public_id', $containerPublicId))
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        if ($containerPublicId !== null && $containerIds === []) {
            throw (new ModelNotFoundException)->setModel(Container::class, [$containerPublicId]);
        }

        return $this->handle($containerIds, $query);
    }

    /**
     * Search the files of these projects.
     *
     * @param  array<int, int>  $containerIds
     * @return Collection<int, ProjectFileSearchHitData>
     */
    public function handle(array $containerIds, string $query, int $limit = self::MAX_HITS): Collection
    {
        $words = $this->words($query);

        if ($containerIds === [] || $words === []) {
            return collect();
        }

        $chunks = ProjectFileChunk::query()
            ->select('project_file_chunks.*')
            ->join('project_files', 'project_files.id', '=', 'project_file_chunks.file_id')
            ->whereIn('project_files.container_id', $containerIds)
            ->whereNull('project_files.deleted_at')
            ->where('project_files.status', ProjectFileStatus::Ready)
            ->with(['file' => fn ($file) => $file->withoutGlobalScope('stack')->with('container:id,public_id')]);

        $this->match($chunks, $query, $words);

        return $chunks->limit($limit)->get()->map(fn (ProjectFileChunk $chunk): ProjectFileSearchHitData => new ProjectFileSearchHitData(
            file_public_id: $chunk->file->public_id,
            file_name: $chunk->file->name,
            container_public_id: $chunk->file->container->public_id,
            chunk: $chunk->number,
            heading: $chunk->heading,
            context: $chunk->context,
            snippet: $this->snippet($chunk->content, $words),
        ));
    }

    /**
     * @param  Builder<ProjectFileChunk>  $chunks
     * @param  list<string>  $words
     */
    private function match(Builder $chunks, string $query, array $words): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            $chunks->whereRaw("project_file_chunks.search_vector @@ websearch_to_tsquery('simple', translate(?, '._/', '   '))", [$query])
                ->orderByRaw("ts_rank(project_file_chunks.search_vector, websearch_to_tsquery('simple', translate(?, '._/', '   '))) desc", [$query])
                ->orderBy('project_file_chunks.id');

            return;
        }

        foreach ($words as $word) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $word).'%';
            $chunks->where(fn (Builder $chunk) => $chunk->whereLike('project_file_chunks.content', $like)->orWhereLike('project_file_chunks.context', $like));
        }

        $chunks->orderByDesc('project_files.updated_at')->orderBy('project_file_chunks.number');
    }

    /**
     * The query's words, at most eight, without quotes or operators.
     *
     * @return list<string>
     */
    private function words(string $query): array
    {
        return array_slice(array_values(array_unique(array_filter(
            preg_split('/[^\p{L}\p{N}]+/u', Str::lower($query)) ?: [],
            fn (string $word): bool => mb_strlen($word) >= 2 && ! in_array($word, ['or', 'and'], true),
        ))), 0, 8);
    }

    /**
     * Some of the part around the first word found, or its start.
     *
     * @param  list<string>  $words
     */
    private function snippet(string $content, array $words): string
    {
        $lower = Str::lower($content);
        $positions = array_filter(array_map(fn (string $word): int|false => mb_strpos($lower, $word), $words), fn (int|false $position): bool => $position !== false);
        $start = $positions === [] ? 0 : max(0, min($positions) - intdiv(self::SNIPPET_CHARACTERS, 3));
        $snippet = trim(mb_substr($content, $start, self::SNIPPET_CHARACTERS));

        return ($start > 0 ? '…' : '').$snippet.($start + self::SNIPPET_CHARACTERS < mb_strlen($content) ? '…' : '');
    }
}
