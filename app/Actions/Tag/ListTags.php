<?php

namespace App\Actions\Tag;

use App\Actions\Tag\Data\TagData;
use App\Actions\Tag\Helpers\EnsureTagAccess;
use App\Models\Container;
use App\Models\Tag;
use App\Models\User;
use Spatie\LaravelData\DataCollection;

class ListTags
{
    public function __construct(private readonly EnsureTagAccess $access) {}

    /** @return DataCollection<int, TagData> */
    public function handle(Container $container, ?User $user = null): DataCollection
    {
        if ($user !== null) {
            $this->access->container($user, $container);
        }
        $tags = Tag::with(['container', 'stack'])
            ->where('stack_id', $container->stack_id)
            ->where(fn ($query) => $query->whereNull('container_id')->orWhere('container_id', $container->id))
            ->orderBy('normalized_name')
            ->get()
            ->map(fn (Tag $tag): TagData => TagData::fromModel($tag));

        return TagData::collect($tags, DataCollection::class);
    }
}
