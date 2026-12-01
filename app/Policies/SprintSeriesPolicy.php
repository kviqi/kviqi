<?php

namespace App\Policies;

use App\Models\SprintSeries;
use App\Models\User;

class SprintSeriesPolicy
{
    /**
     * Any stack member can list sprint series in their stack.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasStack();
    }

    /**
     * Any stack member can view sprint series in their stack.
     */
    public function view(User $user, SprintSeries $sprintSeries): bool
    {
        return $sprintSeries->stack_id === $user->stack_id;
    }

    /**
     * Any stack member can create sprint series.
     */
    public function create(User $user): bool
    {
        return $user->hasStack();
    }

    /**
     * Any stack member can update sprint series in their stack.
     */
    public function update(User $user, SprintSeries $sprintSeries): bool
    {
        return $sprintSeries->stack_id === $user->stack_id;
    }

    /**
     * Any stack member can delete sprint series in their stack.
     */
    public function delete(User $user, SprintSeries $sprintSeries): bool
    {
        return $sprintSeries->stack_id === $user->stack_id;
    }

    /**
     * Any stack member can create the next sprint in their stack's series.
     */
    public function createNextSprint(User $user, SprintSeries $sprintSeries): bool
    {
        return $sprintSeries->stack_id === $user->stack_id;
    }

    /**
     * Any stack member can carry over tasks within their stack.
     */
    public function carryOver(User $user): bool
    {
        return $user->hasStack();
    }
}
