<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A searchable part of a project file's current version, numbered from 1 in reading order. Its
 * `context` line (the file's name, the first line of its summary, and its heading) is searched
 * with it, so a part that doesn't say what it is about is still found. On Postgres a generated
 * `search_vector` column indexes both.
 *
 * @property int $id
 * @property int $file_id
 * @property int $version_id
 * @property int $number
 * @property string|null $heading
 * @property int|null $page
 * @property string $context
 * @property string $content
 */
#[Unguarded]
class ProjectFileChunk extends Model
{
    public $timestamps = false;

    /**
     * @return BelongsTo<ProjectFile, $this>
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(ProjectFile::class, 'file_id');
    }
}
