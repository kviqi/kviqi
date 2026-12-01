<?php

namespace App\Models;

use App\Enums\ReactionEmoji;
use Database\Factories\ProjectNoteReactionFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One person's reaction to a project note, with the same emoji as task comments.
 *
 * @property int $id
 * @property int $project_note_id
 * @property int $user_id
 * @property ReactionEmoji $emoji
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class ProjectNoteReaction extends Model
{
    /** @use HasFactory<ProjectNoteReactionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'emoji' => ReactionEmoji::class,
        ];
    }

    /**
     * @return BelongsTo<ProjectNote, $this>
     */
    public function note(): BelongsTo
    {
        return $this->belongsTo(ProjectNote::class, 'project_note_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
