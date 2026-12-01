<?php

namespace App\Models;

use Database\Factories\ProjectFileVersionFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One upload of a project file: its bytes on `disk` at `path`. Versions are numbered from 1 and
 * never change.
 *
 * @property int $id
 * @property int $file_id
 * @property int $number
 * @property string $disk
 * @property string $path
 * @property string $mime_type
 * @property int $size bytes
 * @property string $sha256
 * @property int|null $uploaded_by
 * @property Carbon $created_at
 */
#[Unguarded]
class ProjectFileVersion extends Model
{
    /** @use HasFactory<ProjectFileVersionFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'number' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ProjectFile, $this>
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(ProjectFile::class, 'file_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
