<?php

namespace App\Mcp\Access;

use App\Models\Container;
use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * The personal MCP server's access: the signed-in person, seeing everything they can see
 * in their own stack, and writing wherever the policies let them, as in the UI.
 *
 * A platform admin is limited to their own stack here, with a stack admin's view, so an
 * AI acting as them can't wander into other people's stacks.
 *
 * Bound as a scoped instance, and read from the signed-in user, again if that changes.
 */
class PersonToolAccess extends ToolAccess
{
    private ?User $viewer = null;

    public function grants(string $tool): bool
    {
        return true;
    }

    /**
     * The signed-in person.
     *
     * @throws AuthenticationException when nobody, or no person in a stack, is signed in
     */
    public function author(): User
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $user->isPerson() || ! $user->hasStack()) {
            throw new AuthenticationException('Sign in to kviqi as a person in a stack.');
        }

        return $user;
    }

    /**
     * The signed-in person, limited to their own stack. The copy is never saved.
     *
     * @throws AuthenticationException when nobody, or no person in a stack, is signed in
     */
    public function viewer(): User
    {
        $person = $this->author();

        if ($this->viewer === null || ! $this->viewer->is($person)) {
            $this->viewer = self::withinOwnStack($person);
            $this->forgetAllowedContainers();
        }

        return $this->viewer;
    }

    /**
     * Every container in the stack, before the person's visibility is applied.
     *
     * @return Builder<Container>
     */
    protected function candidateContainers(): Builder
    {
        return Container::query()->withoutGlobalScope('stack');
    }

    /**
     * A person writes on a task wherever the task policy lets them view it, as commenting does in the UI.
     */
    protected function canWriteOn(Task $task): bool
    {
        return Gate::forUser($this->viewer())->allows('view', $task);
    }

    protected function audience(): string
    {
        return 'you';
    }
}
