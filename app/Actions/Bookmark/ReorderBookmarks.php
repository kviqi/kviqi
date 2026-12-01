<?php

namespace App\Actions\Bookmark;

use App\Actions\Bookmark\Data\ReorderBookmarksData;
use App\Actions\Realtime\BroadcastUserChange;
use App\Models\Bookmark;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReorderBookmarks
{
    public function __construct(
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * Put the person's bookmarks in the given order, in one update of the rows that move.
     * Bookmarks left out of the list, such as ones whose target they can no longer see, keep their
     * place after the listed ones.
     *
     * @throws ValidationException when an id is not one of the person's bookmarks in their stack
     */
    public function handle(User $user, ReorderBookmarksData $data): void
    {
        $bookmarks = Bookmark::query()
            ->ownedBy($user)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'public_id', 'sort_order']);

        $ordered = collect($data->bookmark_public_ids)->unique()->values();
        $known = $bookmarks->pluck('public_id');

        if ($ordered->diff($known)->isNotEmpty()) {
            throw ValidationException::withMessages([
                'bookmark_public_ids' => ['The order can only include your own bookmarks.'],
            ]);
        }

        $bookmarksByPublicId = $bookmarks->keyBy('public_id');

        /** @var array<int, int> $sortOrderById the new place of each bookmark that moves */
        $sortOrderById = [];

        foreach ($ordered->merge($known->diff($ordered))->values() as $sortOrder => $publicId) {
            $bookmark = $bookmarksByPublicId->get($publicId);

            if ((int) $bookmark->sort_order !== $sortOrder) {
                $sortOrderById[(int) $bookmark->id] = $sortOrder;
            }
        }

        if ($sortOrderById !== []) {
            $cases = str_repeat(' WHEN ? THEN CAST(? AS INTEGER)', count($sortOrderById));
            $bindings = collect($sortOrderById)->flatMap(fn (int $sortOrder, int $id): array => [$id, $sortOrder])->all();

            Bookmark::query()
                ->ownedBy($user)
                ->whereKey(array_keys($sortOrderById))
                ->update(['sort_order' => DB::query()->selectRaw("CASE bookmarks.id{$cases} END", $bindings)]);
        }

        $this->broadcastUserChange->handle((int) $user->id, 'bookmark');
    }
}
