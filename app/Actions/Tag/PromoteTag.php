<?php

namespace App\Actions\Tag;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Tag\Data\TagData;
use App\Actions\Tag\Helpers\EnsureTagAccess;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PromoteTag
{
    public function __construct(
        private readonly BroadcastStackChange $broadcast,
        private readonly EnsureTagAccess $access,
    ) {}

    public function handle(Tag $tag, User $user): TagData
    {
        $this->access->promote($user, $tag);
        $canonical = DB::transaction(function () use ($tag): Tag {
            $tag = Tag::query()->lockForUpdate()->findOrFail($tag->id);

            if ($tag->container_id === null) {
                return $tag;
            }

            $global = Tag::query()
                ->where('stack_id', $tag->stack_id)
                ->where('scope_key', 'global')
                ->where('normalized_name', $tag->normalized_name)
                ->lockForUpdate()
                ->first();

            if ($global === null) {
                $tag->update(['container_id' => null, 'scope_key' => 'global']);
                $global = $tag;
            }

            Tag::query()
                ->where('stack_id', $tag->stack_id)
                ->where('normalized_name', $tag->normalized_name)
                ->whereKeyNot($global->id)
                ->orderBy('id')
                ->chunkById(100, function ($duplicates) use ($global): void {
                    foreach ($duplicates as $duplicate) {
                        DB::table('task_tags')
                            ->where('tag_id', $duplicate->id)
                            ->orderBy('task_id')
                            ->chunk(500, function ($rows) use ($global): void {
                                DB::table('task_tags')->insertOrIgnore($rows->map(fn ($row): array => [
                                    'task_id' => $row->task_id,
                                    'tag_id' => $global->id,
                                ])->all());
                            });

                        $duplicate->delete();
                    }
                });

            return $global;
        });

        $this->broadcast->forStackId($canonical->stack_id, 'tag', $canonical->public_id);

        return TagData::fromModel($canonical);
    }
}
