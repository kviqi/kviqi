<?php

namespace App\Actions\Tag;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Tag\Data\CreateTagData;
use App\Actions\Tag\Data\TagData;
use App\Actions\Tag\Helpers\EnsureTagAccess;
use App\Actions\Tag\Helpers\TagNames;
use App\Models\Container;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateTag
{
    public function __construct(
        private readonly TagNames $names,
        private readonly BroadcastStackChange $broadcast,
        private readonly EnsureTagAccess $access,
    ) {}

    public function handle(Container $container, CreateTagData $data, User $user): TagData
    {
        $this->access->container($user, $container);
        $name = $this->names->normalize($data->name);
        $global = Tag::query()
            ->where('stack_id', $container->stack_id)
            ->where('scope_key', 'global')
            ->where('normalized_name', $name['normalized'])
            ->first();

        if ($global !== null) {
            return TagData::fromModel($global);
        }

        $existing = Tag::query()
            ->where('stack_id', $container->stack_id)
            ->where('scope_key', 'container:'.$container->id)
            ->where('normalized_name', $name['normalized'])
            ->exists();

        if ($existing) {
            throw ValidationException::withMessages(['name' => ['A tag with this name already exists in this container.']]);
        }

        $tag = Tag::create([
            'public_id' => Str::upper(Str::random(10)),
            'stack_id' => $container->stack_id,
            'container_id' => $container->id,
            'scope_key' => 'container:'.$container->id,
            'name' => $name['name'],
            'normalized_name' => $name['normalized'],
            'color' => $data->color,
        ]);

        $this->broadcast->forStackId($container->stack_id, 'tag', $tag->public_id);

        return TagData::fromModel($tag);
    }
}
