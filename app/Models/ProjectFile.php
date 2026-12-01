<?php

namespace App\Models;

use App\Actions\Container\Helpers\ContainerViewer;
use App\Enums\ProjectFileReader;
use App\Enums\ProjectFileStatus;
use App\Models\Concerns\BelongsToStack;
use Database\Factories\ProjectFileFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A file on a project, which everyone who can see the project sees. It may have been added on
 * one of the project's tasks, or a comment there (`task_id`, `comment_id`). Its bytes are in its
 * versions; what kviqi read from the current one is its `summary` and its chunks, for search.
 *
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property int $container_id
 * @property int|null $uploaded_by
 * @property int|null $requested_by the person an agent saved it for, who may delete it too
 * @property int|null $task_id
 * @property int|null $comment_id
 * @property string $name
 * @property int|null $current_version_id
 * @property string|null $summary
 * @property ProjectFileStatus $status
 * @property ProjectFileReader|null $reader how kviqi got its text, or tried to
 * @property string|null $unreadable_reason why it has no text, in words for people
 * @property int $chunk_count how many searchable parts kviqi read from the current version
 * @property int $text_characters how long their text is, together
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 */
#[Unguarded]
class ProjectFile extends Model
{
    /** @use HasFactory<ProjectFileFactory> */
    use BelongsToStack, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProjectFileStatus::class,
            'reader' => ProjectFileReader::class,
            'chunk_count' => 'integer',
            'text_characters' => 'integer',
        ];
    }

    /**
     * Use the opaque public id in route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * Resolve a file only when its project is one the signed-in person can see.
     */
    public function resolveRouteBinding($value, $field = null): ?static
    {
        $user = auth()->user();
        $file = $user instanceof User ? static::query()->with('container')->where('public_id', $value)->first() : null;

        return $file?->container !== null && app(ContainerViewer::class)->allows($user, $file->container) ? $file : null;
    }

    /**
     * Whether this person may delete it, when they can see it: its uploader, the person an agent
     * saved it for, a stack admin of its stack, or a platform admin.
     */
    public function isDeletableBy(User $user): bool
    {
        return $user->is_admin
            || in_array((int) $user->id, [(int) $this->uploaded_by, (int) $this->requested_by], true)
            || ($user->isStackAdmin() && (int) $this->stack_id === (int) $user->stack_id);
    }

    /**
     * The first line of its summary, which says what the file is, for lists and search.
     */
    public function summaryFirstLine(): ?string
    {
        $line = $this->summary === null ? '' : trim(explode("\n", trim($this->summary), 2)[0]);

        return $line === '' ? null : $line;
    }

    /**
     * @return BelongsTo<Container, $this>
     */
    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * The person an agent saved it for.
     *
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * @return BelongsTo<TaskComment, $this>
     */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(TaskComment::class, 'comment_id');
    }

    /**
     * @return BelongsTo<ProjectFileVersion, $this>
     */
    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(ProjectFileVersion::class, 'current_version_id');
    }

    /**
     * Newest first.
     *
     * @return HasMany<ProjectFileVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(ProjectFileVersion::class, 'file_id')->orderByDesc('number');
    }

    /**
     * In order.
     *
     * @return HasMany<ProjectFileChunk, $this>
     */
    public function chunks(): HasMany
    {
        return $this->hasMany(ProjectFileChunk::class, 'file_id')->orderBy('number');
    }
}
