<?php

namespace App\Actions\Bookmark;

use App\Actions\Bookmark\Data\AddBookmarkData;
use App\Actions\Bookmark\Helpers\BookmarkableTargets;
use App\Actions\Bookmark\Helpers\GenerateBookmarkPublicId;
use App\Actions\Realtime\BroadcastUserChange;
use App\Enums\BookmarkKind;
use App\Enums\ContainerType;
use App\Models\Bookmark;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\SprintSeries;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class AddBookmark
{
    public function __construct(
        private readonly BookmarkableTargets $bookmarkableTargets,
        private readonly GenerateBookmarkPublicId $generateBookmarkPublicId,
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * Bookmark a container (or one of a project's tabs), a sprint series or a conversation the
     * person can see in their stack, after their other bookmarks. A project can be bookmarked once
     * per tab. Bookmarking the same thing again returns the bookmark already there, and tells
     * nobody.
     *
     * @throws ValidationException when there is no such target the person can see, or the tab is not a project's
     */
    public function handle(User $user, AddBookmarkData $data): Bookmark
    {
        $target = match ($data->kind) {
            BookmarkKind::Container => $this->visibleContainer($user, $data->target_public_id),
            BookmarkKind::Conversation => $this->visibleConversation($user, $data->target_public_id),
            BookmarkKind::SprintSeries => $this->visibleSprintSeries($user, $data->target_public_id),
        };

        if ($target === null) {
            throw ValidationException::withMessages([
                'target_public_id' => ['There is nothing you can bookmark with that id.'],
            ]);
        }

        if ($data->tab !== null && ! $this->hasTabs($target)) {
            throw ValidationException::withMessages([
                'tab' => ['Only a project has tabs to bookmark.'],
            ]);
        }

        $bookmark = Bookmark::query()->withoutGlobalScope('stack')->createOrFirst([
            'user_id' => $user->id,
            'bookmarkable_type' => $data->kind->value,
            'bookmarkable_id' => $target->getKey(),
            'tab' => $data->tab->value ?? '',
        ], [
            'public_id' => $this->generateBookmarkPublicId->handle(),
            'stack_id' => $user->stack_id,
            'sort_order' => $this->nextSortOrder($user),
        ]);

        if ($bookmark->wasRecentlyCreated) {
            $this->broadcastUserChange->handle((int) $user->id, 'bookmark', $bookmark->public_id);
        }

        return $bookmark;
    }

    private function hasTabs(Model $target): bool
    {
        return $target instanceof Container && $target->type === ContainerType::Project;
    }

    private function visibleContainer(User $user, string $publicId): ?Container
    {
        return $this->bookmarkableTargets->containers($user)->where('public_id', $publicId)->first();
    }

    private function visibleConversation(User $user, string $publicId): ?Conversation
    {
        return $this->bookmarkableTargets->conversations($user)->where('public_id', $publicId)->first();
    }

    private function visibleSprintSeries(User $user, string $publicId): ?SprintSeries
    {
        return $this->bookmarkableTargets->sprintSeries($user)->where('public_id', $publicId)->first();
    }

    private function nextSortOrder(User $user): int
    {
        $last = Bookmark::query()->ownedBy($user)->max('sort_order');

        return $last === null ? 0 : (int) $last + 1;
    }
}
