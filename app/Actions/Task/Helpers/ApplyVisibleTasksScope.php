<?php

namespace App\Actions\Task\Helpers;

use App\Actions\Container\Helpers\ContainerViewer;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ApplyVisibleTasksScope
{
    public function __construct(
        private readonly ContainerViewer $containerViewer,
    ) {}

    /**
     * Apply ListTasks visibility: stack scope + container visibility.
     *
     * Platform admins are unrestricted. Stack admins see all tasks in their stack.
     * Members see tasks in stack-visible containers and containers they are invited to.
     *
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    public function handle(Builder $query, User $user): Builder
    {
        return $query
            ->when(
                ! $user->is_admin,
                fn (Builder $builder) => $builder->whereHas(
                    'container',
                    fn ($containerQuery) => $containerQuery->where('stack_id', $user->stack_id),
                ),
            )
            ->when(
                ! $user->is_admin && ! $user->isStackAdmin(),
                fn (Builder $builder) => $builder->where(function ($visibleQuery) use ($user): void {
                    $visibleQuery
                        ->whereHas(
                            'container',
                            fn ($containerQuery) => $this->containerViewer->restrict($containerQuery, $user),
                        )
                        ->orWhereHas(
                            'secondaryPlacements.container',
                            fn ($containerQuery) => $this->containerViewer->restrict($containerQuery, $user),
                        );
                }),
            );
    }
}
