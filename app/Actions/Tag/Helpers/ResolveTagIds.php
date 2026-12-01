<?php

namespace App\Actions\Tag\Helpers;

use App\Models\Container;
use App\Models\Tag;
use Illuminate\Validation\ValidationException;

class ResolveTagIds
{
    /**
     * @param  list<string>  $publicIds
     * @return list<int>
     */
    public function handle(Container $container, array $publicIds): array
    {
        $unique = array_values(array_unique($publicIds));
        $tags = Tag::query()
            ->whereIn('public_id', $unique)
            ->where('stack_id', $container->stack_id)
            ->where(fn ($query) => $query->whereNull('container_id')->orWhere('container_id', $container->id))
            ->get();

        if ($tags->count() !== count($unique)) {
            throw ValidationException::withMessages(['tag_public_ids' => ['One or more tags are unavailable in this container.']]);
        }

        return $tags->modelKeys();
    }
}
