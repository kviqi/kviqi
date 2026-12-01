<?php

namespace App\Http\Controllers\Web;

use App\Actions\Stack\CancelStackInvite;
use App\Actions\Stack\ChangeStackUserRole;
use App\Actions\Stack\Data\ChangeStackUserRoleData;
use App\Actions\Stack\Data\InviteStackUserData;
use App\Actions\Stack\Data\RemoveStackUserData;
use App\Actions\Stack\InviteStackUser;
use App\Actions\Stack\ListStackInvites;
use App\Actions\Stack\ListStackUsers;
use App\Actions\Stack\RemoveStackUser;
use App\Http\Controllers\Controller;
use App\Models\StackInvite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StackController extends Controller
{
    public function __construct(
        private readonly InviteStackUser $inviteStackUser,
        private readonly ListStackUsers $listStackUsers,
        private readonly ListStackInvites $listStackInvites,
        private readonly CancelStackInvite $cancelStackInvite,
        private readonly ChangeStackUserRole $changeStackUserRole,
        private readonly RemoveStackUser $removeStackUser,
    ) {}

    /** Render the stack's people and the invites still waiting. */
    public function members(Request $request): Response
    {
        Gate::authorize('manage-stack-users');

        return Inertia::render('stack-settings/members', [
            'members' => $this->listStackUsers->handle($request->user(), peopleOnly: true),
            'invites' => $this->listStackInvites->handle($request->user()),
        ]);
    }

    public function storeInvite(InviteStackUserData $data, Request $request): RedirectResponse
    {
        Gate::authorize('manage-stack-users');

        $this->inviteStackUser->handle($request->user(), $data);

        return redirect()->back();
    }

    /** Cancel an invite that has not been accepted. */
    public function destroyInvite(StackInvite $stackInvite, Request $request): RedirectResponse
    {
        Gate::authorize('manage-stack-users');

        $this->cancelStackInvite->handle($request->user(), $stackInvite);

        return redirect()->back();
    }

    /** Make a member an admin, or an admin a member. An admin who steps down can't see this page any more. */
    public function updateMemberRole(ChangeStackUserRoleData $data, Request $request): RedirectResponse
    {
        Gate::authorize('manage-stack-users');

        $this->changeStackUserRole->handle($request->user(), $data);

        return $request->user()->fresh()->isStackAdmin() ? redirect()->back() : redirect()->route('dashboard');
    }

    /** Remove a person from the stack and sign them out everywhere. */
    public function destroyMember(RemoveStackUserData $data, Request $request): RedirectResponse
    {
        Gate::authorize('manage-stack-users');

        $this->removeStackUser->handle($request->user(), $data);

        return redirect()->back();
    }
}
