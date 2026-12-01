<?php

namespace App\Actions\ProjectFile;

use App\Actions\ProjectFile\Data\ProjectFileChunkData;
use App\Actions\ProjectFile\Data\ProjectFileTextData;
use App\Actions\ProjectFile\Data\ReadProjectFileData;
use App\Models\ProjectFile;
use App\Models\ProjectFileChunk;

class ReadProjectFile
{
    /**
     * The most parts one read gives.
     */
    public const int MAX_CHUNKS = 10;

    /**
     * A file this short is read whole when no parts are asked for.
     */
    public const int WHOLE_FILE_CHARACTERS = 20000;

    /**
     * Read a file's text by its parts' numbers, at most `MAX_CHUNKS` at a time. With no numbers,
     * a short file is read whole and a long one from its start. Callers check the person can see it.
     */
    public function handle(ProjectFile $file, ?ReadProjectFileData $data = null): ProjectFileTextData
    {
        $count = $file->chunk_count;
        $whole = $data?->from_chunk === null && $data?->to_chunk === null && $file->text_characters <= self::WHOLE_FILE_CHARACTERS;
        $from = $whole ? 1 : max(1, $data->from_chunk ?? 1);
        $to = $whole ? $count : min($data->to_chunk ?? PHP_INT_MAX, $from + self::MAX_CHUNKS - 1, $count);

        $chunks = $from > $to ? [] : array_values(ProjectFileChunk::query()
            ->where('file_id', $file->id)
            ->whereBetween('number', [$from, $to])
            ->orderBy('number')
            ->get()
            ->map(fn (ProjectFileChunk $chunk): ProjectFileChunkData => ProjectFileChunkData::fromModel($chunk))
            ->all());

        return new ProjectFileTextData(
            file_public_id: $file->public_id,
            name: $file->name,
            status: $file->status,
            chunk_count: $count,
            from_chunk: $chunks === [] ? null : $from,
            to_chunk: $chunks === [] ? null : $to,
            has_more: $chunks !== [] && $to < $count,
            chunks: $chunks,
        );
    }
}
