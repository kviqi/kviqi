<?php

namespace App\Actions\Bookmark\Helpers;

use App\Actions\Bookmark\Data\BookmarkData;
use App\Actions\Conversation\Helpers\BuildConversationData;
use App\Enums\BookmarkKind;
use App\Enums\ContainerType;
use App\Models\Bookmark;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\SprintSeries;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Turns a person's bookmarks into what their sidebar draws. A bookmark whose target is gone, is in
 * another stack, or that the person can no longer see is left out. Targets are read in one query
 * per kind, whatever the number of bookmarks, and containers in none when the caller has the
 * sidebar's visible containers already.
 */
class BuildBookmarkData
{
    public function __construct(
        private readonly BookmarkableTargets $bookmarkableTargets,
        private readonly BuildConversationData $buildConversationData,
    ) {}

    /**
     * @param  Collection<int, Bookmark>  $bookmarks  the person's own, in the order to return them
     * @param  list<int>|null  $awaitingApprovalIds  from `AiApproval::awaitingDecisionIdsFor($user)`, when the caller has read them already
     * @param  EloquentCollection<int, Container>|null  $sidebarContainers  from `LoadSidebarContainers`, when the caller has read them already
     * @return Collection<int, BookmarkData>
     */
    public function handle(Collection $bookmarks, User $user, ?array $awaitingApprovalIds = null, ?EloquentCollection $sidebarContainers = null): Collection
    {
        $containers = $this->visibleContainers($this->targetIds($bookmarks, BookmarkKind::Container), $user, $sidebarContainers);
        $conversations = $this->visibleConversations($this->targetIds($bookmarks, BookmarkKind::Conversation), $user, $awaitingApprovalIds);
        $series = $this->visibleSprintSeries($this->targetIds($bookmarks, BookmarkKind::SprintSeries), $user);
        $latestSprints = $this->latestSprints(array_values($series->keys()->all()), $user);

        return $bookmarks
            ->map(fn (Bookmark $bookmark): ?BookmarkData => match ($bookmark->kind()) {
                BookmarkKind::Container => $this->containerBookmark($bookmark, $containers->get($bookmark->bookmarkable_id)),
                BookmarkKind::Conversation => $this->conversationBookmark($bookmark, $conversations->get($bookmark->bookmarkable_id), $user),
                BookmarkKind::SprintSeries => $this->sprintSeriesBookmark(
                    $bookmark,
                    $series->get($bookmark->bookmarkable_id),
                    $latestSprints->get($bookmark->bookmarkable_id),
                ),
            })
            ->filter()
            ->values();
    }

    /**
     * One bookmark as the sidebar draws it.
     */
    public function dataOf(Bookmark $bookmark, User $user): BookmarkData
    {
        return $this->handle($bookmark->newCollection([$bookmark]), $user)->firstOrFail();
    }

    /**
     * @param  Collection<int, Bookmark>  $bookmarks
     * @return list<int>
     */
    private function targetIds(Collection $bookmarks, BookmarkKind $kind): array
    {
        return array_values($bookmarks
            ->filter(fn (Bookmark $bookmark): bool => $bookmark->bookmarkable_type === $kind->value)
            ->map(fn (Bookmark $bookmark): int => (int) $bookmark->bookmarkable_id)
            ->all());
    }

    /**
     * The sidebar's containers are the ones the person can see, across stacks for a platform
     * admin, so only their own stack's are kept, as `BookmarkableTargets` does.
     *
     * @param  list<int>  $ids
     * @param  EloquentCollection<int, Container>|null  $sidebarContainers
     * @return Collection<int, Container>
     */
    private function visibleContainers(array $ids, User $user, ?EloquentCollection $sidebarContainers): Collection
    {
        if ($ids === []) {
            return collect();
        }

        if ($sidebarContainers !== null) {
            return $sidebarContainers
                ->where('stack_id', $user->stack_id)
                ->whereIn('id', $ids)
                ->keyBy('id');
        }

        return $this->bookmarkableTargets
            ->containers($user)
            ->select(['id', 'public_id', 'name', 'type'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');
    }

    /**
     * @param  list<int>  $ids
     * @param  list<int>|null  $awaitingApprovalIds
     * @return Collection<int, Conversation>
     */
    private function visibleConversations(array $ids, User $user, ?array $awaitingApprovalIds): Collection
    {
        if ($ids === []) {
            return collect();
        }

        $conversations = $this->buildConversationData
            ->withUnreadCount(
                $this->bookmarkableTargets
                    ->conversations($user)
                    ->select(['id', 'public_id', 'kind', 'title', 'stack_id'])
                    ->whereIn('id', $ids),
                $user,
                $awaitingApprovalIds,
            )
            ->get();

        $conversations
            ->filter(fn (Conversation $conversation): bool => $conversation->isDirect())
            ->load('participants:id,conversation_id,user_id', 'participants.user:id,name,kind,avatar_emoji');

        return $conversations->keyBy('id');
    }

    private function containerBookmark(Bookmark $bookmark, ?Container $container): ?BookmarkData
    {
        if ($container === null) {
            return null;
        }

        return new BookmarkData(
            public_id: $bookmark->public_id,
            kind: BookmarkKind::Container,
            target_public_id: $container->public_id,
            name: $container->name,
            container_type: $container->type,
            conversation_kind: null,
            avatar_emoji: null,
            unread_count: null,
            tab: $bookmark->tab(),
            container_public_id: $container->public_id,
        );
    }

    /**
     * A sprint series opens the sprint it is on now. Left out when the person can see none of its
     * sprints or its backlog any more.
     */
    private function sprintSeriesBookmark(Bookmark $bookmark, ?SprintSeries $series, ?Container $latestSprint): ?BookmarkData
    {
        if ($series === null || $latestSprint === null) {
            return null;
        }

        return new BookmarkData(
            public_id: $bookmark->public_id,
            kind: BookmarkKind::SprintSeries,
            target_public_id: $series->public_id,
            name: $series->name,
            container_type: $latestSprint->type,
            conversation_kind: null,
            avatar_emoji: null,
            unread_count: null,
            tab: null,
            container_public_id: $latestSprint->public_id,
        );
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, SprintSeries>
     */
    private function visibleSprintSeries(array $ids, User $user): Collection
    {
        if ($ids === []) {
            return collect();
        }

        return $this->bookmarkableTargets
            ->sprintSeries($user)
            ->select(['id', 'public_id', 'name'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');
    }

    /**
     * Each series' latest sprint the person can see: the one running today, else the one that
     * started last, else the next to start. A series with no sprint yet opens its backlog.
     *
     * @param  list<int>  $seriesIds
     * @return Collection<int, Container> by series id
     */
    private function latestSprints(array $seriesIds, User $user): Collection
    {
        if ($seriesIds === []) {
            return collect();
        }

        $today = now()->startOfDay();

        return $this->bookmarkableTargets
            ->containers($user)
            ->select(['id', 'public_id', 'type', 'sprint_series_id', 'sprint_series_role', 'series_sequence', 'start_date', 'end_date'])
            ->whereIn('sprint_series_id', $seriesIds)
            ->where(function (Builder $query): void {
                $query
                    ->where(fn (Builder $sprints) => $sprints->where('type', ContainerType::Sprint->value)->whereNotNull('series_sequence'))
                    ->orWhere('sprint_series_role', 'backlog');
            })
            ->get()
            ->groupBy('sprint_series_id')
            ->map(function (EloquentCollection $members) use ($today): ?Container {
                $sprints = $members
                    ->filter(fn (Container $container): bool => $container->type === ContainerType::Sprint && $container->series_sequence !== null)
                    ->sortByDesc(fn (Container $sprint): int => (int) $sprint->series_sequence);
                $hasStarted = fn (Container $sprint): bool => $sprint->start_date !== null && $sprint->start_date->lte($today);

                return $sprints->first(fn (Container $sprint): bool => $hasStarted($sprint)
                        && ($sprint->end_date === null || $sprint->end_date->gte($today)))
                    ?? $sprints->first($hasStarted)
                    ?? $sprints->last()
                    ?? $members->first(fn (Container $container): bool => $container->sprint_series_role === 'backlog');
            })
            ->filter();
    }

    /**
     * Named the way the inbox names it: a chat by its title, a channel by its name (without `#`,
     * which `conversation_kind` lets the page add), and a direct conversation by the other people
     * in it, whose agent gives the picture. Only a direct conversation's participants are loaded:
     * the page draws a chat's or channel's own icon.
     */
    private function conversationBookmark(Bookmark $bookmark, ?Conversation $conversation, User $user): ?BookmarkData
    {
        if ($conversation === null) {
            return null;
        }

        $others = $conversation->isGroup()
            ? collect()
            : $this->buildConversationData
                ->otherParticipants($conversation, $user)
                ->map(fn (ConversationParticipant $participant): User => $participant->user);

        $name = match (true) {
            $conversation->isGroup() && filled($conversation->title) => (string) $conversation->title,
            $others->isEmpty() => 'Conversation',
            default => $others->pluck('name')->implode(', '),
        };

        return new BookmarkData(
            public_id: $bookmark->public_id,
            kind: BookmarkKind::Conversation,
            target_public_id: $conversation->public_id,
            name: $name,
            container_type: null,
            conversation_kind: $conversation->kind,
            avatar_emoji: $others->first(fn (User $other): bool => $other->isAgent())?->avatar_emoji,
            unread_count: $this->buildConversationData->unreadCountOf($conversation),
            tab: null,
            container_public_id: null,
        );
    }
}
