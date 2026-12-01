<?php

namespace App\Actions\ProjectNote\Data;

use App\Actions\Shared\Data\ReactionSummaryData;
use App\Actions\Task\Data\TaskAssigneeData;
use App\Models\ProjectNote;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A note on a project's notice board, as `viewer` sees it. */
#[TypeScript]
class ProjectNoteData extends Data
{
    /**
     * @param  list<ReactionSummaryData>  $reactions
     */
    public function __construct(
        public readonly string $public_id,
        public readonly string $body,
        public readonly TaskAssigneeData $author,
        public readonly bool $is_pinned,
        public readonly string $created_at,
        public readonly ?string $edited_at,
        public readonly bool $can_edit,
        public readonly bool $can_delete,
        public readonly bool $can_pin,
        public readonly array $reactions,
    ) {}

    /** Expects `user`, `reactions` and `container` loaded. */
    public static function fromModel(ProjectNote $note, User $viewer): self
    {
        $can = fn (string $ability): bool => Gate::forUser($viewer)->allows($ability, $note);

        return new self(
            public_id: $note->public_id,
            body: $note->body,
            author: TaskAssigneeData::fromModel($note->user),
            is_pinned: $note->pinned_at !== null,
            created_at: $note->created_at->toIso8601String(),
            edited_at: $note->edited_at?->toIso8601String(),
            can_edit: $can('update'),
            can_delete: $can('delete'),
            can_pin: $can('pin'),
            reactions: ReactionSummaryData::summarize($note->reactions, $viewer),
        );
    }
}
