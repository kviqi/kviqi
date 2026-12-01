<?php

namespace App\Actions\Shared\Helpers;

use App\Enums\ReactionEmoji;
use App\Models\ProjectNoteReaction;
use App\Models\TaskCommentReaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * One reaction each, as on task comments and project notes: a first reaction
 * is added, the same emoji again takes it back, and another one replaces it.
 */
class ToggleSingleReaction
{
    /**
     * @template TReaction of TaskCommentReaction|ProjectNoteReaction
     * @template TParent of Model
     *
     * @param  HasMany<TReaction, TParent>  $reactions  the comment's or note's reactions
     */
    public function handle(HasMany $reactions, User $user, ReactionEmoji $emoji): void
    {
        DB::transaction(function () use ($reactions, $user, $emoji): void {
            $existing = (clone $reactions)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($existing === null) {
                $reactions->create(['user_id' => $user->id, 'emoji' => $emoji]);

                return;
            }

            if ($existing->emoji === $emoji) {
                $existing->delete();

                return;
            }

            $existing->update(['emoji' => $emoji]);
        });
    }
}
