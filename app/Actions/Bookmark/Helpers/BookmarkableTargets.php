<?php

namespace App\Actions\Bookmark\Helpers;

use App\Actions\Container\Helpers\ApplyVisibleContainersScope;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\SprintSeries;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * What a person may bookmark and see bookmarked, in the stack they are in now, even when they are
 * a platform admin. Adding a bookmark and listing bookmarks use the same rule.
 */
class BookmarkableTargets
{
    public function __construct(
        private readonly ApplyVisibleContainersScope $applyVisibleContainersScope,
    ) {}

    /**
     * The containers they can see, by the rule the container list uses.
     *
     * @return Builder<Container>
     */
    public function containers(User $user): Builder
    {
        return $this->applyVisibleContainersScope->handle(
            Container::query()->withoutGlobalScope('stack')->where('stack_id', $user->stack_id),
            $user,
        );
    }

    /**
     * The sprint series with a sprint or backlog they can see.
     *
     * @return Builder<SprintSeries>
     */
    public function sprintSeries(User $user): Builder
    {
        return SprintSeries::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', $user->stack_id)
            ->whereIn('id', $this->containers($user)->whereNotNull('sprint_series_id')->select('sprint_series_id'));
    }

    /**
     * The conversations they take part in.
     *
     * @return Builder<Conversation>
     */
    public function conversations(User $user): Builder
    {
        return Conversation::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', $user->stack_id)
            ->withParticipant($user);
    }
}
