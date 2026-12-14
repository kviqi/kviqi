<?php

namespace App\Models;

use App\Enums\ExportScope;
use App\Enums\ExportStatus;
use App\Models\Concerns\BelongsToStack;
use Database\Factories\StackExportFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One export: a zip of the stack's data (`scope` stack) or of one person's own (`scope` person),
 * built by `BuildExportJob` onto `disk` at `path`. Only the person who started it downloads it,
 * until `expires_at`; then `PurgeExpiredExports` removes the zip and the row.
 *
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property int|null $user_id
 * @property ExportScope $scope
 * @property ExportStatus $status
 * @property string|null $disk
 * @property string|null $path
 * @property int|null $size bytes
 * @property array<string, int>|null $counts how many records of each kind it holds
 * @property string|null $error
 * @property Carbon|null $finished_at
 * @property Carbon|null $expires_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Table('stack_exports')]
#[Unguarded]
class StackExport extends Model
{
    /** @use HasFactory<StackExportFactory> */
    use BelongsToStack, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scope' => ExportScope::class,
            'status' => ExportStatus::class,
            'size' => 'integer',
            'counts' => 'array',
            'finished_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
