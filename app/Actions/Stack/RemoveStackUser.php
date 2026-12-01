<?php

namespace App\Actions\Stack;

use App\Actions\Agent\DeleteAgent;
use App\Actions\Stack\Data\RemoveStackUserData;
use App\Actions\Stack\Helpers\EnsureAnotherStackAdmin;
use App\Actions\Stack\Helpers\FindStackMember;
use App\Actions\Stack\Helpers\RevokeUserAccess;
use App\Enums\StackRole;
use App\Models\AiAgent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RemoveStackUser
{
    public function __construct(
        private readonly FindStackMember $findStackMember,
        private readonly EnsureAnotherStackAdmin $ensureAnotherStackAdmin,
        private readonly RevokeUserAccess $revokeUserAccess,
        private readonly DeleteAgent $deleteAgent,
    ) {}

    /**
     * Take a person out of the stack and away from everything in it. They are signed out
     * everywhere, their own machines are revoked and their personal agents are deleted.
     * They come off their projects and tasks, and the tasks and comments they wrote stay.
     * The last admin can't be removed, and an admin can't remove themselves.
     *
     * @throws ValidationException
     */
    public function handle(User $admin, RemoveStackUserData $data): void
    {
        $member = DB::transaction(function () use ($admin, $data): User {
            $member = $this->findStackMember->handle($admin, $data->email);

            if ($member->is($admin)) {
                throw ValidationException::withMessages([
                    'email' => ['You can\'t remove yourself.'],
                ]);
            }

            $this->ensureAnotherStackAdmin->handle($member);

            $member->containers()->detach();
            $member->assignedTasks()->detach();
            $member->stakeholderTasks()->detach();
            $member->update(['stack_id' => null, 'stack_role' => StackRole::Member]);

            $this->revokeUserAccess->handle($member);

            return $member;
        });

        AiAgent::query()
            ->where('owner_user_id', $member->id)
            ->get()
            ->each(fn (AiAgent $agent) => $this->deleteAgent->handle($agent));
    }
}
