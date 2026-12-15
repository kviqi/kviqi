<?php

namespace App\Http\Middleware;

use App\Actions\Agent\ListAssignableAgents;
use App\Actions\Bookmark\ListBookmarks;
use App\Actions\Container\Helpers\LoadSidebarContainers;
use App\Actions\Container\ListSidebarContainers;
use App\Actions\Conversation\CountUnreadMessages;
use App\Actions\ForYou\CountForYou;
use App\Actions\Navigation\ListNavigationStatusSets;
use App\Actions\Todo\GetNextTodo;
use App\Actions\User\Data\MeStackData;
use App\Models\AiApproval;
use App\Models\Container;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function __construct(
        private readonly ListSidebarContainers $listSidebarContainers,
        private readonly ListNavigationStatusSets $listNavigationStatusSets,
        private readonly GetNextTodo $getNextTodo,
        private readonly ListAssignableAgents $listAssignableAgents,
        private readonly CountUnreadMessages $countUnreadMessages,
        private readonly CountForYou $countForYou,
        private readonly ListBookmarks $listBookmarks,
        private readonly LoadSidebarContainers $loadSidebarContainers,
    ) {}

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        /**
         * Rows two props both need are read once and shared between them: the approvals waiting
         * for the person's decision, which the bookmarks and the inbox count both count as unread,
         * and the sidebar's containers, which the bookmarks reuse when this response loaded them.
         * Props resolve in order, so the containers come before the bookmarks; a partial reload
         * of only the bookmarks reads just the bookmarked containers.
         *
         * @var list<int>|null $awaitingApprovalIds
         */
        $awaitingApprovalIds = null;

        /** @var EloquentCollection<int, Container>|null $sidebarContainers */
        $sidebarContainers = null;

        /** @return list<int> */
        $awaitingApprovalIdsOf = function (User $user) use (&$awaitingApprovalIds): array {
            return $awaitingApprovalIds ??= AiApproval::awaitingDecisionIdsFor($user);
        };

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
            ],
            'workspace' => $this->workspace($user),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'sidebar' => [
                'containers' => $user !== null && $user->hasStack()
                    ? function () use ($user, &$sidebarContainers) {
                        return $this->listSidebarContainers->handle($user, $sidebarContainers = $this->loadSidebarContainers->handle($user));
                    }
                    : [],
                'bookmarks' => $user !== null && $user->hasStack()
                    ? function () use ($user, &$sidebarContainers, $awaitingApprovalIdsOf) {
                        return $this->listBookmarks->handle($user, $awaitingApprovalIdsOf($user), $sidebarContainers);
                    }
                    : [],
                'status_sets' => $user !== null && $user->hasStack()
                    ? fn () => $this->listNavigationStatusSets->handle($user)->all()
                    : [],
            ],
            'next_todo' => $user !== null && $user->hasStack()
                ? fn () => $this->getNextTodo->handle($user)
                : null,
            // The tasks in the For you inbox with something new, however many lines each has.
            'activity_unread_count' => $user !== null && $user->hasStack()
                ? fn () => $this->countForYou->countNew($user)
                : 0,
            'inbox_unread_count' => $user !== null && $user->hasStack()
                ? fn () => $this->countUnreadMessages->handle($user, $awaitingApprovalIdsOf($user))
                : 0,
            'assignable_agents' => $user !== null && $user->hasStack()
                ? fn () => $this->listAssignableAgents->handle($user)
                : [],
            // The largest project file an upload may be, for the Files page, task sheets and comments.
            'files_max_size_mb' => (int) config('files.max_size_mb'),
        ];
    }

    private function workspace(?User $user): ?MeStackData
    {
        if ($user === null || ! $user->hasStack()) {
            return null;
        }

        $user->loadMissing('stack');

        return $user->stack !== null
            ? MeStackData::fromModel($user->stack)
            : null;
    }
}
