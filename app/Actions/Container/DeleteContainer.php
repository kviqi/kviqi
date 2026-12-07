<?php

namespace App\Actions\Container;

use App\Actions\Realtime\BroadcastStackChange;
use App\Enums\ConversationKind;
use App\Models\Bookmark;
use App\Models\Container;
use App\Models\Conversation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteContainer
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Soft-delete a container. Deleted tasks and placements stay with it, since it is only soft-deleted.
     * Bookmarks of it are removed, since nobody can open it any more, and its chats become plain
     * chats again, so they show in the Chat sidebar.
     *
     * @throws ValidationException when the container still has live tasks or secondary placements
     */
    public function handle(Container $container): void
    {
        if ($container->isSeriesBacklog()) {
            throw ValidationException::withMessages([
                'container' => ['The sprint series backlog container cannot be deleted directly. Delete the sprint series instead.'],
            ]);
        }

        if ($container->tasks()->exists() || $container->taskContainerPlacements()->exists()) {
            throw ValidationException::withMessages([
                'container' => [
                    'This container still has tasks or secondary placements. Move or delete them before deleting the container.',
                ],
            ]);
        }

        $stackId = (int) $container->stack_id;
        $publicId = $container->public_id;

        DB::transaction(function () use ($container): void {
            $container->delete();

            Bookmark::query()->withoutGlobalScope('stack')->whereMorphedTo('bookmarkable', $container)->delete();

            Conversation::query()
                ->withoutGlobalScope('stack')
                ->where('container_id', $container->id)
                ->where('kind', ConversationKind::Chat->value)
                ->toBase()
                ->update(['container_id' => null]);
        });

        $this->broadcastStackChange->forStackId($stackId, 'container', $publicId);
    }
}
