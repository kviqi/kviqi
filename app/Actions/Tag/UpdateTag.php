<?php

namespace App\Actions\Tag;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Tag\Data\TagData;
use App\Actions\Tag\Data\UpdateTagData;
use App\Actions\Tag\Helpers\EnsureTagAccess;
use App\Actions\Tag\Helpers\TagNames;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class UpdateTag
{
    public function __construct(
        private readonly TagNames $names,
        private readonly BroadcastStackChange $broadcast,
        private readonly EnsureTagAccess $access,
    ) {}

    public function handle(Tag $tag, UpdateTagData $data, User $user): TagData
    {
        $this->access->update($user, $tag);
        $name = $this->names->normalize($data->name);
        $duplicate = Tag::query()
            ->where('stack_id', $tag->stack_id)
            ->where('normalized_name', $name['normalized'])
            ->when($tag->container_id !== null, fn ($query) => $query->whereIn('scope_key', ['global', $tag->scope_key]))
            ->whereKeyNot($tag->id)
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages(['name' => ['A tag with this name already exists in this scope.']]);
        }

        $tag->update(['name' => $name['name'], 'normalized_name' => $name['normalized'], 'color' => $data->color]);
        $this->broadcast->forStackId($tag->stack_id, 'tag', $tag->public_id);

        return TagData::fromModel($tag);
    }
}
