<?php

namespace App\Http\Controllers\Api;

use App\Actions\ApiToken\CreateApiToken;
use App\Actions\ApiToken\Data\CreateApiTokenData;
use App\Actions\Stack\AcceptStackInvite;
use App\Actions\Stack\CancelStackInvite;
use App\Actions\Stack\ChangeStackUserRole;
use App\Actions\Stack\CreateStack;
use App\Actions\Stack\Data\ChangeStackUserRoleData;
use App\Actions\Stack\Data\CreateStackData;
use App\Actions\Stack\Data\CreateStackResultData;
use App\Actions\Stack\Data\InviteStackUserData;
use App\Actions\Stack\Data\RegisterUserData;
use App\Actions\Stack\Data\RegisterUserResultData;
use App\Actions\Stack\Data\RemoveStackUserData;
use App\Actions\Stack\Data\StackData;
use App\Actions\Stack\Data\StackInviteData;
use App\Actions\Stack\Data\StackUserData;
use App\Actions\Stack\GetStack;
use App\Actions\Stack\InviteStackUser;
use App\Actions\Stack\ListPendingStackInvites;
use App\Actions\Stack\ListStackInvites;
use App\Actions\Stack\ListStackUsers;
use App\Actions\Stack\RegisterUser;
use App\Actions\Stack\RemoveStackUser;
use App\Actions\User\Data\UserData;
use App\Http\Controllers\Controller;
use App\Models\StackInvite;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class StackController extends Controller
{
    public function __construct(
        private readonly RegisterUser $registerUser,
        private readonly CreateApiToken $createApiToken,
        private readonly CreateStack $createStack,
        private readonly GetStack $getStack,
        private readonly ListStackUsers $listStackUsers,
        private readonly InviteStackUser $inviteStackUser,
        private readonly ListStackInvites $listStackInvites,
        private readonly ListPendingStackInvites $listPendingStackInvites,
        private readonly AcceptStackInvite $acceptStackInvite,
        private readonly CancelStackInvite $cancelStackInvite,
        private readonly ChangeStackUserRole $changeStackUserRole,
        private readonly RemoveStackUser $removeStackUser,
    ) {}

    /** Register a new user account. */
    public function register(RegisterUserData $data): RegisterUserResultData
    {
        $user = $this->registerUser->handle($data);
        event(new Registered($user));

        $token = $this->createApiToken->handle(
            $user,
            new CreateApiTokenData(name: 'registration'),
        );

        return new RegisterUserResultData(
            token: $token->token,
            user: UserData::fromModel($user),
        );
    }

    /** Create a workspace and default backlog. */
    public function createStack(CreateStackData $data, Request $request): CreateStackResultData
    {
        return $this->createStack->handle($request->user(), $data);
    }

    /**
     * Return pending stack invitations for the authenticated user.
     *
     * @return Collection<int, StackInviteData>
     */
    public function pendingInvites(Request $request): Collection
    {
        return $this->listPendingStackInvites->handle($request->user());
    }

    /** Accept a stack invitation. */
    public function acceptInvite(StackInvite $stackInvite, Request $request): StackInviteData
    {
        return $this->acceptStackInvite->handle($request->user(), $stackInvite);
    }

    /** Return the current user's stack. */
    public function show(Request $request): StackData
    {
        return $this->getStack->handle($request->user());
    }

    /**
     * Return all users in the current stack.
     *
     * @return Collection<int, StackUserData>
     */
    public function indexUsers(Request $request): Collection
    {
        Gate::authorize('manage-stack-users');

        return $this->listStackUsers->handle($request->user());
    }

    /** Invite a user to the current stack. */
    public function storeInvite(InviteStackUserData $data, Request $request): StackInviteData
    {
        Gate::authorize('manage-stack-users');

        return $this->inviteStackUser->handle($request->user(), $data);
    }

    /**
     * Return all invitations for the current stack.
     *
     * @return Collection<int, StackInviteData>
     */
    public function indexInvites(Request $request): Collection
    {
        Gate::authorize('manage-stack-users');

        return $this->listStackInvites->handle($request->user());
    }

    /** Cancel a stack invitation. */
    public function destroyInvite(StackInvite $stackInvite, Request $request): Response
    {
        Gate::authorize('manage-stack-users');

        $this->cancelStackInvite->handle($request->user(), $stackInvite);

        return response()->noContent();
    }

    /** Make a member an admin, or an admin a member. */
    public function updateUserRole(ChangeStackUserRoleData $data, Request $request): StackUserData
    {
        Gate::authorize('manage-stack-users');

        return $this->changeStackUserRole->handle($request->user(), $data);
    }

    /** Remove a person from the stack and sign them out everywhere. */
    public function destroyUser(RemoveStackUserData $data, Request $request): Response
    {
        Gate::authorize('manage-stack-users');

        $this->removeStackUser->handle($request->user(), $data);

        return response()->noContent();
    }
}
